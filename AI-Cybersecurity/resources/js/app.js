/**
 * AI Assistant — Frontend application entry point.
 *
 * Architecture:
 * - Alpine.js for reactivity (matches Laravel's convention, ships with Vite seamlessly)
 * - Single global "aiApp" component holding all app state
 * - AiService streams responses from the configured Laravel API client and
 *   retains a local fallback for environments without a configured client.
 */
import Alpine from 'alpinejs'
import { marked } from 'marked'
import DOMPurify from 'dompurify'
import hljs from 'highlight.js/lib/common'
import { apiClient } from './services/ApiClient.js'
import './markdown.css'

// --- Configure marked for GitHub-flavoured Markdown ---
marked.setOptions({
  gfm: true,
  breaks: true,
})

// --- Expose helpers on window for Alpine expressions ---
window.marked = marked
window.DOMPurify = DOMPurify
window.hljs = hljs

/**
 * Render markdown into sanitized HTML with syntax highlighting.
 * @param {string} md
 * @returns {string} sanitized HTML
 */
window.renderMarkdown = function (md) {
  const rawHtml = marked.parse(md ?? '')
  const cleanHtml = DOMPurify.sanitize(rawHtml, {
    ADD_ATTR: ['target', 'rel'],
  })
  const wrapper = document.createElement('div')
  wrapper.innerHTML = cleanHtml
  wrapper.querySelectorAll('pre code').forEach((block) => {
    hljs.highlightElement(block)
  })
  return wrapper.innerHTML
}

/**
 * Convert bytes to human-readable size.
 */
window.formatBytes = function (bytes, decimals = 1) {
  if (bytes === 0) return '0 B'
  const k = 1024
  const sizes = ['B', 'KB', 'MB', 'GB', 'TB']
  const i = Math.floor(Math.log(bytes) / Math.log(k))
  return `${parseFloat((bytes / k ** i).toFixed(decimals))} ${sizes[i]}`
}

// --- Generate unique IDs ---
window.generateId = function () {
  return `${Date.now()}-${Math.random().toString(36).substr(2, 9)}`
}

// --- Debounce utility ---
window.debounce = function (fn, delay) {
  let timeoutId
  return (...args) => {
    clearTimeout(timeoutId)
    timeoutId = setTimeout(() => fn(...args), delay)
  }
}

// --- Service: Theme Management ---
class ThemeService {
  constructor() {
    this.storageKey = 'ai-assistant:theme'
  }

  getTheme() {
    return localStorage.getItem(this.storageKey) ?? 'system'
  }

  setTheme(theme) {
    localStorage.setItem(this.storageKey, theme)
    return this.applyTheme(theme)
  }

  applyTheme(theme) {
    const systemDark = window.matchMedia('(prefers-color-scheme: dark)').matches
    const dark = theme === 'dark' || (theme === 'system' && systemDark)
    document.documentElement.classList.toggle('dark', dark)
    document.documentElement.classList.toggle('light', !dark)
    return systemDark
  }

  init() {
    const theme = this.getTheme()
    this.applyTheme(theme)
    return theme
  }

  // Listen for system theme changes
  watchSystemTheme(callback) {
    const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)')
    mediaQuery.addEventListener('change', (event) => {
      const currentTheme = this.getTheme()
      if (currentTheme === 'system') {
        this.applyTheme('system')
      }
      callback(event.matches)
    })
  }
}

// --- Service: Local Storage for Conversations ---
class StorageService {
  constructor() {
    this.conversationsKey = 'ai-assistant:conversations'
    this.currentConversationKey = 'ai-assistant:currentConversation'
  }

  getConversations() {
    try {
      const data = localStorage.getItem(this.conversationsKey)
      return data ? JSON.parse(data) : []
    } catch {
      return []
    }
  }

  saveConversations(conversations) {
    localStorage.setItem(this.conversationsKey, JSON.stringify(conversations))
  }

  getCurrentConversationId() {
    return localStorage.getItem(this.currentConversationKey)
  }

  setCurrentConversationId(id) {
    if (id) {
      localStorage.setItem(this.currentConversationKey, id)
    } else {
      localStorage.removeItem(this.currentConversationKey)
    }
  }

  createConversation(title = 'New Conversation') {
    const conversations = this.getConversations()
    const newConversation = {
      id: generateId(),
      title,
      messages: [],
      createdAt: new Date().toISOString(),
      updatedAt: new Date().toISOString(),
    }
    conversations.unshift(newConversation)
    this.saveConversations(conversations)
    return newConversation
  }

  getConversation(id) {
    const conversations = this.getConversations()
    return conversations.find(c => c.id === id)
  }

  updateConversation(id, updates) {
    const conversations = this.getConversations()
    const index = conversations.findIndex(c => c.id === id)
    if (index !== -1) {
      conversations[index] = { ...conversations[index], ...updates, updatedAt: new Date().toISOString() }
      this.saveConversations(conversations)
      return conversations[index]
    }
    return null
  }

  deleteConversation(id) {
    const conversations = this.getConversations().filter(c => c.id !== id)
    this.saveConversations(conversations)
    const currentId = this.getCurrentConversationId()
    if (currentId === id) {
      this.setCurrentConversationId(conversations[0]?.id ?? null)
    }
  }

  clearAllConversations() {
    this.saveConversations([])
    this.setCurrentConversationId(null)
  }

  addMessage(conversationId, message) {
    const conversation = this.getConversation(conversationId)
    if (conversation) {
      conversation.messages.push(message)
      conversation.updatedAt = new Date().toISOString()
      // Auto-generate title from first user message
      if (conversation.messages.length === 1 && message.role === 'user') {
        conversation.title = message.content.slice(0, 50) + (message.content.length > 50 ? '...' : '')
      }
      this.updateConversation(conversationId, { messages: conversation.messages, title: conversation.title })
      return conversation
    }
    return null
  }

  updateMessage(conversationId, messageId, updates) {
    const conversation = this.getConversation(conversationId)
    if (conversation) {
      const index = conversation.messages.findIndex(m => m.id === messageId)
      if (index !== -1) {
        conversation.messages[index] = { ...conversation.messages[index], ...updates }
        this.updateConversation(conversationId, { messages: conversation.messages })
        return conversation.messages[index]
      }
    }
    return null
  }

  deleteMessage(conversationId, messageId) {
    const conversation = this.getConversation(conversationId)
    if (conversation) {
      conversation.messages = conversation.messages.filter(m => m.id !== messageId)
      this.updateConversation(conversationId, { messages: conversation.messages })
    }
  }
}

// --- Service: AI Responses ---
class AiService {
  constructor() {
    this.apiClient = null; // set to an ApiClient instance to use the real backend
    this.defaultConfig = null; // resolved from the backend on first use
    this.configPromise = null;
    this.mockResponses = [
      "I understand your question. Let me provide a comprehensive answer.",
      "That's an interesting topic. Here's what I think about it...",
      "Great question! Let me break this down for you.",
      "I'd be happy to help with that. Here's my response:",
      "Thanks for asking. Let me share some insights on this topic.",
    ]

    this.codeExamples = {
      javascript: `// Example: Async function with error handling
async function fetchUserData(userId) {
  try {
    const response = await fetch(\`/api/users/\${userId}\`)
    if (!response.ok) {
      throw new Error(\`HTTP error! status: \${response.status}\`)
    }
    const data = await response.json()
    return data
  } catch (error) {
    console.error('Failed to fetch user:', error)
    throw error
  }
}

// Usage
fetchUserData(123).then(user => console.log(user))`,

      python: `# Example: Data processing with pandas
import pandas as pd

def process_sales_data(filepath):
    df = pd.read_csv(filepath)

    # Clean data
    df = df.dropna(subset=['amount', 'date'])
    df['date'] = pd.to_datetime(df['date'])

    # Aggregate by month
    monthly = df.groupby(df['date'].dt.to_period('M'))['amount'].sum()

    return monthly

# Usage
results = process_sales_data('sales.csv')
print(results)`,

      html: `<!-- Example: Semantic HTML structure -->
<article class="card">
  <header>
    <h2>Article Title</h2>
    <time datetime="2024-01-15">January 15, 2024</time>
  </header>
  <section>
    <p>This is a sample article with semantic HTML.</p>
  </section>
  <footer>
    <address>Author Name</address>
  </footer>
</article>`,

      css: `/* Example: Modern CSS with custom properties */
:root {
  --color-primary: #2563eb;
  --color-primary-hover: #1d4ed8;
  --spacing-unit: 8px;
}

.card {
  background: white;
  border-radius: 12px;
  padding: calc(var(--spacing-unit) * 3);
  box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);
  transition: box-shadow 0.2s ease;
}

.card:hover {
  box-shadow: 0 10px 15px -3px rgb(0 0 0 / 0.1);
}`,

      sql: `-- Example: SQL query with CTE
WITH monthly_sales AS (
  SELECT
    DATE_TRUNC('month', order_date) AS month,
    SUM(amount) AS total_sales
  FROM orders
  WHERE order_date >= '2024-01-01'
  GROUP BY DATE_TRUNC('month', order_date)
)
SELECT
  month,
  total_sales,
  LAG(total_sales) OVER (ORDER BY month) AS prev_month_sales,
  total_sales - LAG(total_sales) OVER (ORDER BY month) AS growth
FROM monthly_sales
ORDER BY month;`,
    }
  }

  // Simulate AI response generation
  async generateResponse(userMessage, conversationHistory = []) {
    // Simulate network delay
    await new Promise(resolve => setTimeout(resolve, 500 + Math.random() * 1000))

    // Pick a mock response
    const baseResponse = this.mockResponses[Math.floor(Math.random() * this.mockResponses.length)]

    // Add variety based on message content
    let response = baseResponse
    const lowerMsg = userMessage.toLowerCase()

    if (lowerMsg.includes('code') || lowerMsg.includes('program') || lowerMsg.includes('function')) {
      const languages = Object.keys(this.codeExamples)
      const lang = languages[Math.floor(Math.random() * languages.length)]
      response += `\n\nHere's an example in **${lang}**:\n\n\`\`\`${lang}\n${this.codeExamples[lang]}\n\`\`\``
    } else if (lowerMsg.includes('list') || lowerMsg.includes('steps') || lowerMsg.includes('how to')) {
      response += `\n\nHere are the key steps:\n\n1. First, analyze the requirements\n2. Design the solution architecture\n3. Implement the core functionality\n4. Test thoroughly\n5. Deploy and monitor`
    } else if (lowerMsg.includes('table') || lowerMsg.includes('compare')) {
      response += `\n\nHere's a comparison:\n\n| Feature | Option A | Option B |\n|---------|----------|----------|\n| Speed   | Fast     | Medium   |\n| Cost    | Low      | High     |\n| Flexibility | High  | Medium   |`
    } else {
      response += `\n\nIs there anything specific you'd like me to elaborate on?`
    }

    return {
      id: generateId(),
      role: 'assistant',
      content: response,
      timestamp: new Date().toISOString(),
      status: 'completed',
    }
  }

  // Fetch default config from backend (cached)
  async getDefaultConfig() {
    if (this.defaultConfig) return this.defaultConfig
    if (this.configPromise) return this.configPromise

    this.configPromise = (async () => {
      try {
        this.defaultConfig = await this.apiClient.getDefaultConfig()
        return this.defaultConfig
      } catch (error) {
        this.defaultConfig = null
        throw error
      } finally {
        this.configPromise = null
      }
    })()

    return this.configPromise
  }

  // Streaming response — uses the real backend when configured, mocks otherwise
  async *streamResponse(userMessage, conversationHistory = []) {
    if (this.apiClient) {
      yield* this._streamFromApi(userMessage, conversationHistory)
      return
    }

    yield* this._streamFromMock(userMessage, conversationHistory)
  }

  async *_streamFromApi(userMessage, conversationHistory) {
    const messageId = generateId()
    let accumulated = ''

    try {
      const config = await this.getDefaultConfig()
      if (!config) {
        throw new Error('No default AI model configured')
      }

      for await (const chunk of this.apiClient.streamResponse(userMessage, conversationHistory, config)) {
        if (chunk.error) {
          throw new Error(chunk.error)
        }

        if (chunk.content) {
          accumulated += chunk.content
          yield {
            id: messageId,
            role: 'assistant',
            content: accumulated,
            timestamp: new Date().toISOString(),
            status: 'generating',
          }
        }
      }

      if (!accumulated.trim()) {
        throw new Error('The configured AI provider returned an empty response.')
      }

      yield {
        id: messageId,
        role: 'assistant',
        content: accumulated,
        timestamp: new Date().toISOString(),
        status: 'completed',
      }
    } catch (error) {
      if (error.name === 'AbortError') {
        yield {
          id: messageId,
          role: 'assistant',
          content: accumulated,
          timestamp: new Date().toISOString(),
          status: 'completed',
        }
        return
      }
      throw error
    }
  }

  async *_streamFromMock(userMessage, conversationHistory) {
    const fullResponse = await this.generateResponse(userMessage, conversationHistory)
    const words = fullResponse.content.split(' ')

    let accumulated = ''
    for (let i = 0; i < words.length; i++) {
      accumulated += words[i] + (i < words.length - 1 ? ' ' : '')
      yield {
        ...fullResponse,
        content: accumulated,
        status: 'generating',
      }
      await new Promise(resolve => setTimeout(resolve, 30 + Math.random() * 50))
    }

    yield {
      ...fullResponse,
      status: 'completed',
    }
  }
}

// --- Initialize Services ---
const themeService = new ThemeService()
const storageService = new StorageService()
const aiService = new AiService()
aiService.apiClient = apiClient

// --- Alpine store: the single source of truth for UI state ---
document.addEventListener('alpine:init', () => {
  // UI Store - global UI state
  Alpine.store('ui', {
    // Theme
    theme: themeService.init(),
    isSystemDark: window.matchMedia('(prefers-color-scheme: dark)').matches,
    themeListenerInitialized: false,
    init() {
      if (this.themeListenerInitialized) return
      this.themeListenerInitialized = true
      this.isSystemDark = window.matchMedia('(prefers-color-scheme: dark)').matches
      themeService.watchSystemTheme((systemDark) => {
        this.isSystemDark = systemDark
      })
    },
    setTheme(theme) {
      this.isSystemDark = themeService.setTheme(theme)
      this.theme = theme
    },

    // Sidebar / Mobile drawer
    sidebarOpen: true,
    mobileDrawerOpen: false,
    toggleSidebar() {
      this.sidebarOpen = !this.sidebarOpen
    },
    openMobileDrawer() {
      this.mobileDrawerOpen = true
    },
    closeMobileDrawer() {
      this.mobileDrawerOpen = false
    },

    // Dialogs
    showPreferences: false,
    showAbout: false,
    showDeleteConfirm: false,
    deleteConfirmType: null, // 'current' | 'all'
    pendingConversationId: null,

    openPreferences() { this.showPreferences = true },
    closePreferences() { this.showPreferences = false },
    openAbout() { this.showAbout = true },
    closeAbout() { this.showAbout = false },
    confirmDeleteConversation(id, type = 'current') {
      this.pendingConversationId = id
      this.deleteConfirmType = type
      this.showDeleteConfirm = true
    },
    cancelDelete() {
      this.showDeleteConfirm = false
      this.pendingConversationId = null
      this.deleteConfirmType = null
    },
    executeDelete() {
      if (this.deleteConfirmType === 'all') {
        storageService.clearAllConversations()
        this.$dispatch('conversations-changed')
      } else if (this.pendingConversationId) {
        storageService.deleteConversation(this.pendingConversationId)
        this.$dispatch('conversations-changed')
      }
      this.cancelDelete()
    },

    // Toasts
    toasts: [],
    addToast(message, type = 'info', duration = 4000) {
      const id = generateId()
      this.toasts.push({ id, message, type })
      if (duration > 0) {
        setTimeout(() => this.removeToast(id), duration)
      }
      return id
    },
    removeToast(id) {
      this.toasts = this.toasts.filter(t => t.id !== id)
    },

    // Search
    searchQuery: '',
    searchResults: [],
    isSearching: false,
  })

  // App Store - main application state
  Alpine.store('app', {
    conversations: [],
    currentConversation: null,
    currentConversationId: null,
    initialized: false,

    // Composer state
    composerContent: '',
    attachments: [],
    isComposing: false,

    // AI Generation state
    isSubmitting: false,
    isGenerating: false,
    currentGeneratingMessageId: null,
    abortController: null,

    // Editing state
    editingMessageId: null,
    editingContent: '',

    // Initialize
    async init() {
      if (this.initialized) return
      this.initialized = true

      this.conversations = storageService.getConversations()
      const currentId = storageService.getCurrentConversationId()
      const currentConversation = this.conversations.find(conversation => conversation.id === currentId)
      const emptyConversation = currentConversation?.messages.length === 0
        ? currentConversation
        : this.conversations.find(conversation => conversation.messages.length === 0)

      if (emptyConversation) {
        this.loadConversation(emptyConversation.id)
      } else {
        this.createNewConversation()
      }

      // Listen for storage changes
      window.addEventListener('storage', (e) => {
        if (e.key === 'ai-assistant:conversations') {
          this.conversations = storageService.getConversations()
        }
      })
    },

    // Conversation management
    createNewConversation() {
      const conversation = storageService.createConversation()
      this.conversations.unshift(conversation)
      this.loadConversation(conversation.id)
      Alpine.store('ui').closeMobileDrawer()
      return conversation
    },

    loadConversation(id) {
      const conversation = storageService.getConversation(id)
      if (conversation) {
        this.currentConversation = conversation
        this.currentConversationId = id
        storageService.setCurrentConversationId(id)
        Alpine.store('ui').closeMobileDrawer()
      }
    },

    deleteConversation(id) {
      if (this.conversations.length <= 1) {
        Alpine.store('ui').addToast('Cannot delete the last conversation', 'warning')
        return
      }
      Alpine.store('ui').confirmDeleteConversation(id, 'current')
    },

    deleteMessage(conversationId, messageId) {
      storageService.deleteMessage(conversationId, messageId)
      const updatedConv = storageService.getConversation(conversationId)
      if (updatedConv) {
        const idx = this.conversations.findIndex(c => c.id === conversationId)
        if (idx !== -1) this.conversations[idx] = updatedConv
        if (this.currentConversationId === conversationId) {
          this.currentConversation = updatedConv
        }
      }
    },

    clearAllConversations() {
      Alpine.store('ui').confirmDeleteConversation(null, 'all')
    },

    updateConversationTitle(id, title) {
      storageService.updateConversation(id, { title })
      const conv = this.conversations.find(c => c.id === id)
      if (conv) conv.title = title
    },

    // Search
    searchConversations(query) {
      Alpine.store('ui').searchQuery = query
      if (!query.trim()) {
        Alpine.store('ui').searchResults = []
        Alpine.store('ui').isSearching = false
        return
      }
      Alpine.store('ui').isSearching = true
      const conversations = storageService.getConversations()
      const results = conversations.flatMap(conv =>
        conv.messages
          .filter(m => m.content.toLowerCase().includes(query.toLowerCase()))
          .map(m => ({
            conversationId: conv.id,
            conversationTitle: conv.title,
            messageId: m.id,
            content: m.content,
            role: m.role,
            timestamp: m.timestamp,
          }))
      ).slice(0, 20)
      Alpine.store('ui').searchResults = results
      Alpine.store('ui').isSearching = false
    },

    // Composer
    setComposerContent(content) {
      this.composerContent = content
    },

    addAttachment(file) {
      if (this.attachments.length >= 5) {
        Alpine.store('ui').addToast('Maximum 5 attachments allowed', 'warning')
        return
      }
      const attachment = {
        id: generateId(),
        name: file.name,
        size: file.size,
        type: file.type,
        file,
        preview: file.type.startsWith('image/') ? URL.createObjectURL(file) : null,
      }
      this.attachments.push(attachment)
    },

    removeAttachment(id) {
      const attachment = this.attachments.find(a => a.id === id)
      if (attachment?.preview) {
        URL.revokeObjectURL(attachment.preview)
      }
      this.attachments = this.attachments.filter(a => a.id !== id)
    },

    clearAttachments() {
      this.attachments.forEach(a => {
        if (a.preview) URL.revokeObjectURL(a.preview)
      })
      this.attachments = []
    },

    // Message handling
    async sendMessage() {
      if (this.isSubmitting || this.isGenerating) return

      const content = this.composerContent.trim()
      if (!content && this.attachments.length === 0) return
      this.isSubmitting = true

      if (!this.currentConversation) {
        this.createNewConversation()
      }

      // Add user message
      const userMessage = {
        id: generateId(),
        role: 'user',
        content,
        attachments: this.attachments.map(a => ({
          id: a.id,
          name: a.name,
          size: a.size,
          type: a.type,
        })),
        timestamp: new Date().toISOString(),
        status: 'sent',
      }

      storageService.addMessage(this.currentConversationId, userMessage)
      this.currentConversation.messages.push(userMessage)

      // Clear composer
      this.composerContent = ''
      const attachments = [...this.attachments]
      this.clearAttachments()

      // Check if AI is configured before generating
      try {
        if (aiService.apiClient) {
          await aiService.getDefaultConfig()
        }
      } catch (error) {
        // No AI configured - show helpful message
        const errorMessage = {
          id: generateId(),
          role: 'assistant',
          content: 'No AI model is configured yet. Please ask an administrator to configure a model before chatting.',
          timestamp: new Date().toISOString(),
          status: 'completed',
        }
        storageService.addMessage(this.currentConversationId, errorMessage)
        this.currentConversation.messages.push(errorMessage)
        Alpine.store('ui').addToast('No AI model configured', 'warning')
        Alpine.store('ui').closeMobileDrawer()
        this.isSubmitting = false
        return
      }

      // Start AI response
      try {
        await this.generateAIResponse(content)
      } finally {
        this.isSubmitting = false
      }

      Alpine.store('ui').closeMobileDrawer()
    },

    async generateAIResponse(userMessage = null) {
      if (this.isGenerating) return

      const lastUserMessage = this.currentConversation.messages
        .filter(message => message.role === 'user')
        .at(-1)
      const prompt = userMessage ?? lastUserMessage?.content ?? ''
      const history = this.currentConversation.messages
        .filter(message => message.id !== lastUserMessage?.id
          && ['user', 'assistant'].includes(message.role)
          && message.status !== 'error'
          && message.status !== 'generating')
        .map(message => ({ role: message.role, content: message.content }))

      this.isGenerating = true

      // Create assistant message placeholder
      const assistantMessage = {
        id: generateId(),
        role: 'assistant',
        content: '',
        timestamp: new Date().toISOString(),
        status: 'generating',
      }

      storageService.addMessage(this.currentConversationId, assistantMessage)
      this.currentConversation.messages.push(assistantMessage)
      this.currentGeneratingMessageId = assistantMessage.id

      try {
        // Stream the response
        for await (const chunk of aiService.streamResponse(prompt, history)) {
          storageService.updateMessage(this.currentConversationId, assistantMessage.id, {
            content: chunk.content,
            status: chunk.status,
          })

          const msg = this.currentConversation.messages.find(m => m.id === assistantMessage.id)
          if (msg) {
            msg.content = chunk.content
            msg.status = chunk.status
          }
        }
      } catch (error) {
        // Error state
        const errorMessage = 'Sorry, I could not get a response from the AI provider. Check the configuration and try again.'
        storageService.updateMessage(this.currentConversationId, assistantMessage.id, {
          content: errorMessage,
          status: 'error',
        })
        const msg = this.currentConversation.messages.find(m => m.id === assistantMessage.id)
        if (msg) {
          msg.content = errorMessage
          msg.status = 'error'
        }
        Alpine.store('ui').addToast('Failed to generate response', 'error')
      } finally {
        this.isGenerating = false
        this.currentGeneratingMessageId = null
      }
    },

    stopGeneration() {
      this.isGenerating = false
      this.currentGeneratingMessageId = null
      // The message will remain with status 'generating' - user can retry
    },

    retryMessage(messageId) {
      const message = this.currentConversation.messages.find(m => m.id === messageId)
      if (!message || message.role !== 'assistant') return

      // Remove this and any subsequent messages
      const index = this.currentConversation.messages.findIndex(m => m.id === messageId)
      this.currentConversation.messages = this.currentConversation.messages.slice(0, index)
      storageService.updateConversation(this.currentConversationId, {
        messages: this.currentConversation.messages,
      })

      // Regenerate
      this.generateAIResponse()
    },

    regenerateMessage(messageId) {
      this.retryMessage(messageId)
    },

    // Edit message
    startEdit(messageId) {
      const message = this.currentConversation.messages.find(m => m.id === messageId)
      if (!message || message.role !== 'user') return
      this.editingMessageId = messageId
      this.editingContent = message.content
    },

    cancelEdit() {
      this.editingMessageId = null
      this.editingContent = ''
    },

    saveEdit() {
      if (!this.editingMessageId) return

      storageService.updateMessage(this.currentConversationId, this.editingMessageId, {
        content: this.editingContent,
      })

      const msg = this.currentConversation.messages.find(m => m.id === this.editingMessageId)
      if (msg) msg.content = this.editingContent

      this.editingMessageId = null
      this.editingContent = ''

      // Regenerate AI response after edited user message
      this.generateAIResponse()
    },

    // Copy to clipboard
    async copyToClipboard(text) {
      try {
        await navigator.clipboard.writeText(text)
        Alpine.store('ui').addToast('Copied to clipboard', 'success')
      } catch {
        Alpine.store('ui').addToast('Failed to copy', 'error')
      }
    },

    // Handle file input
    handleFileSelect(event) {
      const files = Array.from(event.target.files)
      files.forEach(file => this.addAttachment(file))
      event.target.value = ''
    },

    // Keyboard shortcuts
    handleKeydown(event) {
      // Cmd/Ctrl + Enter to send
      if ((event.metaKey || event.ctrlKey) && event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault()
        this.sendMessage()
      }
      // Escape to close dialogs/drawer
      if (event.key === 'Escape') {
        Alpine.store('ui').closePreferences()
        Alpine.store('ui').closeAbout()
        Alpine.store('ui').closeMobileDrawer()
        this.cancelEdit()
      }
      // Cmd/Ctrl + K for search
      if ((event.metaKey || event.ctrlKey) && event.key === 'k') {
        event.preventDefault()
        document.getElementById('search-input')?.focus()
      }
      // Cmd/Ctrl + N for new conversation
      if ((event.metaKey || event.ctrlKey) && event.key === 'n') {
        event.preventDefault()
        this.createNewConversation()
      }
    },
  })
})

// Global keydown handler
document.addEventListener('keydown', (event) => {
  Alpine.store('app').handleKeydown(event)
})

Alpine.start()
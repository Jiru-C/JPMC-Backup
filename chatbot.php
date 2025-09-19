<!-- chatbot.php -->
  <div id="chatbot-box" 
  class="fixed bottom-0 right-8 w-[420px] max-w-full max-h-[80vh] bg-white border border-gray-300 rounded-2xl shadow-2xl hidden p-1 overflow-hidden"
  style="z-index: 9999; font-size: 1.08rem;">
  <div class="bg-blue-600 text-white p-5 rounded-t-2xl flex justify-between items-center text-lg">
    <div>
      <h3 class="font-semibold">JPMC Assistant</h3>
      <div id="conversation-level" class="text-xs text-blue-100">Chat Bot</div>
    </div>
    <button id="close-chatbot" class="text-white hover:text-gray-200">&times;</button>
  </div>

  <div id="chatbot-messages"
   class="h-55 overflow-y-auto p-5 space-y-3 text-base" 
   style="font-size: 1.08rem;">

    <div class="text-center text-gray-600 text-sm">
      <p>Hello! I'm JPMC Bot here to help with your questions.</p>
      <p class="mt-2">Ask me anything or choose from the quick questions below</p>
    </div>
  </div>

  <div id="faq-quick-questions" class="p-4 border-t border-gray-200 max-h-40 overflow-y-auto text-base">
    <!-- Quick questions will be rendered here -->
  </div>

  <div class="p-3 border-t border-gray-200 bg-gray-50">
    <div class="flex space-x-3">
      <button id="conversation-history-btn" class="flex-1 px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded text-sm transition-colors">
        📚 History
      </button>
      <button id="new-conversation-btn" class="flex-1 px-4 py-2 bg-blue-200 hover:bg-blue-300 text-blue-700 rounded text-sm transition-colors">
        🆕 New Chat
      </button>
    </div>
  </div>

  <div class="p-4 border-t border-gray-200">
    <div class="flex space-x-3">
      <input type="text" id="chatbot-input" placeholder="Type your question..." class="flex-1 px-4 py-3 border border-gray-300 rounded-lg text-base focus:outline-none focus:border-blue-500">
      <button id="chatbot-send" class="px-6 py-3 bg-blue-600 text-white rounded-lg text-base hover:bg-blue-700 focus:outline-none">Send</button>
    </div>
  </div>
</div>

<!-- <a id="open-chatbot"
   href="#"
   class="fixed bottom-6 right-8 shadow-lg"
   style="z-index:9999;">
  <img src="/JPMC/assets/img/ChatBot-Girl-img.jfif"
       alt="Chatbot Girl"
       class="w-16 h-16 rounded-full object-cover" />
</a> -->

<a id="open-chatbot"
   href="#"
   class="fixed bottom-6 right-6 z-50 bg-white rounded-full shadow-lg p-2 border border-gray-200 hover:bg-gray-100 transition-all">
  <img src="/JPMC/assets/img/ChatBot-Girl-img.jfif"
       alt="Chatbot Girl"
       class="w-14 h-14 rounded-full object-cover"> 
</a>



<script>
  // Global variables to track conversation state
  let conversationHistory = [];
  let currentQuestionLevel = 0;
  let currentCategory = null;

  // Fetch FAQs from database using AJAX
  async function fetchFAQs() {
    try {
      const response = await fetch('get_faqs.php');
      const data = await response.json();
      return data.faqs || [];
    } catch (error) {
      console.error('Error fetching FAQs:', error);
      return [];
    }
  }

  // Initialize FAQ structure with categories and follow-ups
  function initializeFAQStructure(faqs) {
    // Group FAQs by categories
    const categories = {
      'General Information': {
        questions: faqs.filter(faq =>
          faq.question.toLowerCase().includes('what') ||
          faq.question.toLowerCase().includes('how') ||
          faq.question.toLowerCase().includes('why')
        ).slice(0, 5),
        followUps: {
          'Process Details': [
            'Can you explain the process step by step?',
            'What are the key parameters?',
            'How long does it take?'
          ],
          'Benefits': [
            'What are the advantages?',
            'How does it compare to other methods?',
            'What makes it cost-effective?'
          ]
        }
      },
      'Technical Details': {
        questions: faqs.filter(faq =>
          faq.question.toLowerCase().includes('technical') ||
          faq.question.toLowerCase().includes('specification') ||
          faq.question.toLowerCase().includes('parameter')
        ).slice(0, 5),
        followUps: {
          'Implementation': [
            'How do I implement this?',
            'What equipment do I need?',
            'What are the requirements?'
          ],
          'Troubleshooting': [
            'What if something goes wrong?',
            'How do I fix common issues?',
            'What are the warning signs?'
          ]
        }
      },
      'Quality & Standards': {
        questions: faqs.filter(faq =>
          faq.question.toLowerCase().includes('quality') ||
          faq.question.toLowerCase().includes('standard') ||
          faq.question.toLowerCase().includes('certification')
        ).slice(0, 5),
        followUps: {
          'Certification Process': [
            'How do I get certified?',
            'What are the requirements?',
            'How long does certification take?'
          ],
          'Maintaining Standards': [
            'How do I maintain quality?',
            'What regular checks are needed?',
            'How often should I audit?'
          ]
        }
      }
    };

    // If no categories have questions, use all FAQs
    let hasQuestions = false;
    Object.values(categories).forEach(category => {
      if (category.questions.length > 0) hasQuestions = true;
    });

    if (!hasQuestions) {
      categories['All Questions'] = {
        questions: faqs.slice(0, 8),
        followUps: {
          'Learn More': [
            'Can you provide more details?',
            'What are the next steps?',
            'Where can I find additional information?'
          ]
        }
      };
    }

    return categories;
  }

  function renderQuickQuestions(questions = null, category = null) {
    const container = document.getElementById('faq-quick-questions');
    container.innerHTML = '';

    if (questions) {
      // Show specific questions (follow-ups)
      questions.forEach(q => {
        const btn = document.createElement('button');
        btn.textContent = q;
        btn.className = 'faq-btn bg-green-100 hover:bg-green-200 text-green-800 px-3 py-2 rounded-lg text-sm mb-2 mr-2 transition-colors';

        // Handle special conversation management options
        if (q === 'Continue conversation') {
          btn.onclick = () => continueConversation();
        } else if (q === 'Start new topic') {
          btn.onclick = () => {
            conversationHistory = [];
            currentQuestionLevel = 0;
            currentCategory = null;
            appendMessage('Starting a new topic. What would you like to know?', false);
            renderQuickQuestions();
          };
        } else if (q === 'View categories') {
          btn.onclick = () => renderQuickQuestions();
        } else {
          btn.onclick = () => sendUserMessage(q, true);
        }
    
        container.appendChild(btn);
      });
    } else {
      // Show main categories
      const categories = ['General Information', 'Technical Details', 'Quality & Standards'];
      categories.forEach(cat => {
        const btn = document.createElement('button');
        btn.textContent = cat;
        btn.className = 'faq-btn bg-blue-100 hover:bg-blue-200 text-blue-800 px-3 py-2 rounded-lg text-sm mb-2 mr-2 transition-colors';
        btn.onclick = () => showCategoryQuestions(cat);
        container.appendChild(btn);
      });
    }
  }

  function showCategoryQuestions(category) {
    currentCategory = category;
    currentQuestionLevel = 1;

    // Fetch and display questions for this category
    fetchFAQs().then(faqs => {
      const categories = initializeFAQStructure(faqs);
      const categoryData = categories[category];

      if (categoryData && categoryData.questions.length > 0) {
        appendMessage(`Here are some questions about ${category}:`, false);

        const container = document.getElementById('faq-quick-questions');
        container.innerHTML = '';

        categoryData.questions.forEach(faq => {
          const btn = document.createElement('button');
          btn.textContent = faq.question;
          btn.className = 'faq-btn bg-purple-100 hover:bg-purple-200 text-purple-800 px-3 py-2 rounded-lg text-sm mb-2 mr-2 transition-colors';
          btn.onclick = () => sendUserMessage(faq.question, false, faq.answer);
          container.appendChild(btn);
        });
      } else {
        appendMessage(`I don't have specific questions for ${category} yet. Try asking something general or choose another category.`, false);
        renderQuickQuestions();
      }
    });
  }

  function appendMessage(text, isUser, isFollowUp = false) {
    const msgDiv = document.createElement('div');
    msgDiv.className = 'flex ' + (isUser ? 'justify-end' : 'justify-start');

    const bubble = document.createElement('div');
    bubble.className = (isUser ? 'bg-blue-500 text-white' : 'bg-gray-200 text-gray-800') + ' px-3 py-2 rounded-lg text-sm max-w-xs';
    bubble.textContent = text;

    if (isFollowUp) {
      bubble.className += ' border-l-4 border-green-500';
    }

    msgDiv.appendChild(bubble);
    document.getElementById('chatbot-messages').appendChild(msgDiv);

    // Auto-scroll to bottom
    const messagesContainer = document.getElementById('chatbot-messages');
    messagesContainer.scrollTop = messagesContainer.scrollHeight;
  }

  function sendUserMessage(text, isFollowUp = false, directAnswer = null) {
    appendMessage(text, true);

    // Add to conversation history
    conversationHistory.push({
      question: text,
      timestamp: new Date(),
      level: currentQuestionLevel
    });

    setTimeout(async () => {
      if (directAnswer) {
        // Direct answer provided (from category questions)
        appendMessage(directAnswer, false);
        showFollowUpQuestions();
      } else {
        // Search for answer in FAQs
        const faqs = await fetchFAQs();
        const faq = faqs.find(f =>
          f.question.toLowerCase().includes(text.toLowerCase()) ||
          text.toLowerCase().includes(f.question.toLowerCase())
        );

        if (faq) {
          appendMessage(faq.answer, false);
          showFollowUpQuestions();
        } else {
          appendMessage("I don't have a specific answer for that, but I can help guide you to relevant information. Try choosing a category or asking something more specific.", false);
          renderQuickQuestions();
        }
      }
    }, 500);
  }

  function showFollowUpQuestions() {
    currentQuestionLevel++;

    // Get contextual follow-ups based on the last question
    let contextualFollowUps = [];
    if (conversationHistory.length > 0) {
      const lastQuestion = conversationHistory[conversationHistory.length - 1].question;
      contextualFollowUps = getContextualFollowUps(lastQuestion);
    }

    // Show contextual follow-ups if available, otherwise show general ones
    const followUps = contextualFollowUps.length > 0 ? contextualFollowUps : [
      'Can you provide more details?',
      'What are the practical implications?',
      'How does this apply to my situation?',
      'What are the next steps?'
    ];

    appendMessage('What would you like to know more about?', false);
    renderQuickQuestions(followUps);

    // Add conversation continuation options
    setTimeout(() => {
      appendMessage('Or you can start a new conversation by choosing a category:', false);
      renderQuickQuestions();
    }, 1000);
  }

  // Enhanced follow-up questions based on context
  function getContextualFollowUps(lastQuestion) {
    const question = lastQuestion.toLowerCase();

    if (question.includes('material') || question.includes('plastic') || question.includes('polymer')) {
      return [
        'What are the cost implications?',
        'How do I test material compatibility?',
        'What are the environmental considerations?',
        'Can you recommend alternatives?'
      ];
    } else if (question.includes('process') || question.includes('molding') || question.includes('injection')) {
      return [
        'What are the quality control steps?',
        'How do I optimize cycle time?',
        'What safety measures are needed?',
        'How do I maintain the equipment?'
      ];
    } else if (question.includes('quality') || question.includes('defect') || question.includes('problem')) {
      return [
        'How do I prevent this in the future?',
        'What are the root causes?',
        'How do I document the issue?',
        'When should I call for help?'
      ];
    } else if (question.includes('cost') || question.includes('price') || question.includes('budget')) {
      return [
        'What are the hidden costs?',
        'How do I calculate ROI?',
        'What financing options exist?',
        'How do I negotiate better rates?'
      ];
    } else {
      return [
        'Can you provide more details?',
        'What are the practical implications?',
        'How does this apply to my situation?',
        'What are the next steps?'
      ];
    }
  }

  // Show conversation history
  function showConversationHistory() {
    if (conversationHistory.length === 0) {
      appendMessage('No conversation history yet. Start by asking a question!', false);
      return;
    }

    appendMessage('Here\'s your conversation history:', false);
    conversationHistory.forEach((item, index) => {
      const time = new Date(item.timestamp).toLocaleTimeString();
      appendMessage(`${index + 1}. ${item.question} (${time})`, false);
    });

    appendMessage('You can continue from any point or start fresh. What would you like to do?', false);
    renderQuickQuestions(['Continue conversation', 'Start new topic', 'View categories']);
  }

  // Handle conversation continuation
  function continueConversation() {
    if (conversationHistory.length === 0) {
      appendMessage('No previous conversation to continue. Let\'s start fresh!', false);
      renderQuickQuestions();
      return;
    }

    const lastQuestion = conversationHistory[conversationHistory.length - 1];
    appendMessage(`Let\'s continue from: "${lastQuestion.question}"`, false);

    // Show relevant follow-up questions
    const relevantFollowUps = [
      'Can you elaborate on that?',
      'What are the practical implications?',
      'How does this apply to my situation?',
      'What are the next steps?'
    ];

    renderQuickQuestions(relevantFollowUps);
  }

  // Event listeners
  document.getElementById('open-chatbot').addEventListener('click', e => {
    e.preventDefault();
    document.getElementById('chatbot-box').classList.toggle('hidden');

    // Reset conversation when opening
    if (!document.getElementById('chatbot-box').classList.contains('hidden')) {
      conversationHistory = [];
      currentQuestionLevel = 0;
      currentCategory = null;
      renderQuickQuestions();
    }
  });

  // Conversation history button
  document.addEventListener('DOMContentLoaded', () => {
    const historyBtn = document.getElementById('conversation-history-btn');
    const newChatBtn = document.getElementById('new-conversation-btn');

    if (historyBtn) {
      historyBtn.addEventListener('click', showConversationHistory);
    }

    if (newChatBtn) {
      newChatBtn.addEventListener('click', () => {
        conversationHistory = [];
        currentQuestionLevel = 0;
        currentCategory = null;
        appendMessage('Starting a new conversation. What would you like to know?', false);
        renderQuickQuestions();
      });
    }
  });

  document.getElementById('close-chatbot').onclick = () => {
    document.getElementById('chatbot-box').classList.add('hidden');
  };

  document.getElementById('chatbot-send').onclick = () => {
    const input = document.getElementById('chatbot-input');
    const message = input.value.trim();
    if (message) {
      sendUserMessage(message);
      input.value = '';
    }
  };

  document.getElementById('chatbot-input').addEventListener('keypress', (e) => {
    if (e.key === 'Enter') {
      document.getElementById('chatbot-send').click();
    }
  });

  // Initialize chatbot
  document.addEventListener('DOMContentLoaded', () => {
    renderQuickQuestions();
  });
</script>
// Main JavaScript File

$(document).ready(function() {
    // Auto-dismiss alerts after 5 seconds
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 5000);
    
    // Tooltip initialization
    $('[data-toggle="tooltip"]').tooltip();
    
    // Popover initialization
    $('[data-toggle="popover"]').popover();
    
    // Form validation
    $('form').on('submit', function(e) {
        let isValid = true;
        $(this).find('input[required], select[required], textarea[required]').each(function() {
            if (!$(this).val()) {
                $(this).addClass('is-invalid');
                isValid = false;
            } else {
                $(this).removeClass('is-invalid');
            }
        });
        
        if (!isValid) {
            e.preventDefault();
            $('html, body').animate({
                scrollTop: $('.is-invalid:first').offset().top - 100
            }, 500);
        }
    });
    
    // Confirm delete
    $('.confirm-delete').on('click', function(e) {
        if (!confirm('Are you sure you want to delete this item? This action cannot be undone.')) {
            e.preventDefault();
        }
    });
    
    // Auto-save form data (for drafts)
    let formData = {};
    $('form input, form textarea, form select').on('change', function() {
        formData[$(this).attr('name')] = $(this).val();
        localStorage.setItem('formDraft', JSON.stringify(formData));
    });
    
    // Load draft if exists
    let savedDraft = localStorage.getItem('formDraft');
    if (savedDraft) {
        let draft = JSON.parse(savedDraft);
        for (let key in draft) {
            $(`[name="${key}"]`).val(draft[key]);
        }
    }
    
    // Clear draft on successful submit
    $('form').on('submit', function() {
        localStorage.removeItem('formDraft');
    });

    // Sidebar Toggle for Mobile & Desktop
    const sidebar = $('#mainSidebar');
    const toggleBtn = $('#sidebarToggle');
    const closeBtn = $('#sidebarClose');
    const overlay = $('<div class="sidebar-overlay"></div>');

    if (sidebar.length) {
        $('body').append(overlay);

        const closeSidebar = function() {
            sidebar.removeClass('active');
            overlay.removeClass('active');
            $('body').css('overflow', '');
        };

        closeBtn.on('click', closeSidebar);
        overlay.on('click', closeSidebar);

        // Close on link click (for mobile SPA-like feel)
        sidebar.find('.nav-link').on('click', function() {
            if ($(window).width() < 992) {
                closeSidebar();
            }
        });
    }

    // Sidebar Collapse for Desktop
    const sidebarParent = $('#mainSidebar').parent();
    const contentParent = sidebarParent.next();

    function toggleDesktopSidebar() {
        $('body').toggleClass('sidebar-collapsed');
        
        const isCollapsed = $('body').hasClass('sidebar-collapsed');
        localStorage.setItem('sidebarCollapsed', isCollapsed);
        
        if (isCollapsed) {
            sidebarParent.removeClass('col-md-3 col-lg-2').addClass('sidebar-collapsed-col');
            contentParent.removeClass('col-md-9 col-lg-10').addClass('content-collapsed-col');
        } else {
            sidebarParent.addClass('col-md-3 col-lg-2').removeClass('sidebar-collapsed-col');
            contentParent.addClass('col-md-9 col-lg-10').removeClass('content-collapsed-col');
        }
    }

    // Initialize sidebar state from localStorage
    if (localStorage.getItem('sidebarCollapsed') === 'true' && $(window).width() >= 992) {
        $('body').addClass('sidebar-collapsed');
        sidebarParent.removeClass('col-md-3 col-lg-2').addClass('sidebar-collapsed-col');
        contentParent.removeClass('col-md-9 col-lg-10').addClass('content-collapsed-col');
    }

    $('#sidebarCollapseBtn').on('click', function(e) {
        e.preventDefault();
        if ($(window).width() >= 992) {
            toggleDesktopSidebar();
        }
    });

    toggleBtn.on('click', function(e) {
        e.preventDefault();
        if ($(window).width() >= 992) {
            // Desktop toggle (drawer effect)
            toggleDesktopSidebar();
        } else {
            // Mobile toggle (slide over overlay)
            sidebar.addClass('active');
            overlay.addClass('active');
            $('body').css('overflow', 'hidden'); // Prevent scrolling
        }
    });
});

// Format date
function formatDate(dateString) {
    let options = { year: 'numeric', month: 'short', day: 'numeric' };
    return new Date(dateString).toLocaleDateString(undefined, options);
}

// Format time ago
function timeAgo(dateString) {
    let date = new Date(dateString);
    let now = new Date();
    let seconds = Math.floor((now - date) / 1000);
    
    let intervals = {
        year: 31536000,
        month: 2592000,
        week: 604800,
        day: 86400,
        hour: 3600,
        minute: 60,
        second: 1
    };
    
    for (let interval in intervals) {
        let count = Math.floor(seconds / intervals[interval]);
        if (count >= 1) {
            return count + ' ' + interval + (count > 1 ? 's' : '') + ' ago';
        }
    }
    
    return 'just now';
}

// Show loading spinner
function showLoading(element) {
    let spinner = '<div class="spinner-border spinner-border-sm" role="status"></div>';
    $(element).html(spinner).prop('disabled', true);
}

// Hide loading spinner
function hideLoading(element, originalText) {
    $(element).html(originalText).prop('disabled', false);
}

// AJAX wrapper
function ajaxRequest(url, data, successCallback, errorCallback) {
    $.ajax({
        url: url,
        type: 'POST',
        data: data,
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                if (successCallback) successCallback(response);
            } else {
                if (errorCallback) errorCallback(response);
                else showError(response.message || 'An error occurred');
            }
        },
        error: function() {
            if (errorCallback) errorCallback({message: 'Network error'});
            else showError('Network error. Please try again.');
        }
    });
}

// Show error message
function showError(message) {
    let alert = `
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle"></i> ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    $('.container-fluid').prepend(alert);
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 5000);
}

// Show success message
function showSuccess(message) {
    let alert = `
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle"></i> ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    $('.container-fluid').prepend(alert);
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 5000);
}

// Chatbot functionality with local persistence & personalization
$(document).ready(function() {
    const CHAT_STORAGE_KEY = 'recovery_assistant_history';
    const chatbotToggle = $('#chatbot-toggle');
    const userName = chatbotToggle.data('username') || '';
    
    const responses = {
        'hello': `Hello ${userName}! I'm your Recovery Assistant. How can I help you today? ✨`,
        'hi': `Hi ${userName}! Ready to find what's yours or report a find?`,
        'help': 'I can assist you with reporting lost items, searching for found items, or tracking your claims. What would you like to do? 🛠️',
        'lost': 'To report a lost item, click on "Report Lost" in the sidebar. Be descriptive—it helps with matching! 🔍',
        'found': 'Found something? Great! Use the "Report Found" button to list it. You can also upload a photo to help the owner identify it. 📸',
        'claim': 'If you\'ve found your item in our list, click "Claim" and provide a brief description of proof. 📝',
        'status': 'You can check the progress of your claims in the "My Claims" section. ⏳',
        'contact': 'Need more help? You can message the finder directly through the system once your claim is initiated. 📧',
        'admin': 'Administrators oversee the verification process to ensure items reach their rightful owners safely. 🛡️',
        'register': 'You need an account to report or claim items. It only takes a minute to sign up! 🔑',
        'thanks': 'You\'re very welcome! I\'m here if you need anything else. 😊',
        'bye': 'Goodbye! Hope you find what you\'re looking for! 👋',
        'default': 'I\'m still learning! Try asking about "lost items", "found items", or "how to claim". 🤖'
    };

    const suggestions = [
        { text: 'Report Lost Item', query: 'lost' },
        { text: 'How to Claim?', query: 'claim' },
        { text: 'Check Status', query: 'status' },
        { text: 'Contact Help', query: 'contact' }
    ];

    function loadChatHistory() {
        const history = localStorage.getItem(CHAT_STORAGE_KEY);
        if (history) {
            const messages = JSON.parse(history);
            messages.forEach(msg => {
                appendMessage(msg.text, msg.sender, false);
            });
        } else {
            // Initial greeting if no history
            setTimeout(() => {
                const greeting = responses['hello'];
                appendMessage(greeting, 'bot', true);
                renderSuggestions();
            }, 1000);
        }
    }

    function saveChatMessage(text, sender) {
        const history = JSON.parse(localStorage.getItem(CHAT_STORAGE_KEY) || '[]');
        history.push({ text, sender, timestamp: new Date().getTime() });
        localStorage.setItem(CHAT_STORAGE_KEY, JSON.stringify(history));
    }

    function getBotResponse(message) {
        const lowerMessage = message.toLowerCase();
        for (let key in responses) {
            if (lowerMessage.includes(key)) {
                return responses[key];
            }
        }
        return responses['default'];
    }

    function appendMessage(message, sender, shouldSave = true) {
        const messageDiv = $('<div class="chat-message ' + sender + '">' + message + '</div>');
        $('#chatbot-messages').append(messageDiv);
        
        // Auto-scroll to bottom
        scrollChatToBottom();
        
        if (shouldSave) {
            saveChatMessage(message, sender);
        }
    }

    function scrollChatToBottom() {
        const messagesContainer = $('#chatbot-messages');
        // Small timeout to ensure DOM has updated
        setTimeout(() => {
            messagesContainer.stop().animate({ 
                scrollTop: messagesContainer[0].scrollHeight 
            }, 300);
        }, 50);
    }

    function showTyping(show) {
        $('#chatbot-typing').toggle(show);
        if (show) scrollChatToBottom();
    }

    function renderSuggestions() {
        const container = $('#chatbot-suggestions');
        container.empty();
        suggestions.forEach(s => {
            const chip = $('<div class="suggestion-chip">' + s.text + '</div>');
            chip.click(() => handleUserSend(s.query));
            container.append(chip);
        });
    }

    // Toggle Chat Window
    $('#chatbot-toggle').click(function() {
        const window = $('#chatbot-window');
        if (window.hasClass('active')) {
            window.removeClass('active');
        } else {
            window.addClass('active');
            // Small timeout to allow the transition to show the element before scrolling
            setTimeout(() => {
                scrollChatToBottom();
            }, 100);
            if ($('#chatbot-messages').children().length === 0) {
                loadChatHistory();
            }
        }
    });

    $('#chatbot-close').click(function() {
        $('#chatbot-window').removeClass('active');
    });

    // Clear Conversation
    $('#chatbot-clear').click(function() {
        if (confirm('Clear entire conversation history?')) {
            localStorage.removeItem(CHAT_STORAGE_KEY);
            $('#chatbot-messages').empty();
            $('#chatbot-suggestions').empty();
            const resetMsg = responses['hello'];
            appendMessage(resetMsg, 'bot', true);
            renderSuggestions();
        }
    });

    // Send Message Logic
    function handleUserSend(overrideText = null) {
        const userInput = overrideText || $('#chatbot-user-input').val().trim();
        if (userInput) {
            appendMessage(userInput, 'user', true);
            $('#chatbot-user-input').val('');
            $('#chatbot-suggestions').fadeOut(200); // Hide suggestions during response
            
            showTyping(true);
            
            // Random delay between 800ms and 1500ms
            const delay = Math.floor(Math.random() * 700) + 800;
            
            setTimeout(() => {
                showTyping(false);
                const botResponse = getBotResponse(userInput);
                appendMessage(botResponse, 'bot', true);
                
                // Show suggestions again if it was a greeting or help
                if (userInput.includes('hi') || userInput.includes('hello') || userInput.includes('help')) {
                    renderSuggestions();
                    $('#chatbot-suggestions').fadeIn(300);
                } else {
                    $('#chatbot-suggestions').fadeIn(300); // Always show for better UX
                }
            }, delay);
        }
    }

    $('#chatbot-send').click(() => handleUserSend());

    $('#chatbot-user-input').keypress(function(e) {
        if (e.which == 13) {
            handleUserSend();
        }
    });

    // Initialize
    loadChatHistory();
    renderSuggestions();
});
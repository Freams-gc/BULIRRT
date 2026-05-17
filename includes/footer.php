<footer class="system-footer">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center px-4">
            <div>
                &copy; <?php echo date('Y'); ?> <strong><?php echo SITE_NAME; ?></strong>. All rights reserved.
            </div>
            <div>
                <a href="#" class="me-3">Privacy Policy</a>
                <a href="#" class="me-3">Terms of Service</a>
                <a href="#">Contact Support</a>
            </div>
        </div>
    </div>
</footer>

<!-- External and Local Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo SITE_URL; ?>assets/js/main.js"></script>
<?php if (isset($page_scripts)): ?>
    <?php foreach($page_scripts as $script): ?>
        <script src="<?php echo SITE_URL; ?>assets/js/<?php echo $script; ?>.js"></script>
    <?php endforeach; ?>
<?php endif; ?>

<!-- Chatbot Widget -->
<div id="chatbot-widget">
    <div id="chatbot-toggle" title="Recovery Assistant" data-username="<?php echo $_SESSION['user_name'] ?? ''; ?>">
        <div class="pulse-indicator"></div>
        <i class="fas fa-comment-dots fs-4"></i>
    </div>
    <div id="chatbot-window">
        <div id="chatbot-header">
            <div class="d-flex align-items-center">
                <div class="assistant-avatar me-2">
                    <i class="fas fa-robot"></i>
                </div>
                <div>
                    <div class="assistant-name">Recovery Bot</div>
                    <div class="assistant-status"><span class="status-dot"></span> Online</div>
                </div>
            </div>
            <div class="header-actions">
                <button id="chatbot-clear" title="Clear Conversation"><i class="fas fa-redo-alt"></i></button>
                <button id="chatbot-close" title="Close"><i class="fas fa-times"></i></button>
            </div>
        </div>
        <div id="chatbot-messages">
            <!-- Messages will be loaded here -->
        </div>
        <div id="chatbot-suggestions">
            <!-- Suggestion chips will be injected here -->
        </div>
        <div id="chatbot-typing" style="display: none;">
            <span class="dot"></span>
            <span class="dot"></span>
            <span class="dot"></span>
        </div>
        <div id="chatbot-input">
            <input type="text" id="chatbot-user-input" placeholder="Type your message..." autocomplete="off">
            <button id="chatbot-send"><i class="fas fa-paper-plane"></i></button>
        </div>
    </div>
</div>
</body>
</html>
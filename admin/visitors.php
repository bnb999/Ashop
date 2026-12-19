<?php
include 'includes/session.php';
require_once 'includes/layout.php';
require_once __DIR__ . '/includes/visits_panel.php';

admin_header('Visiteurs', 'visitors');
visits_panel();
admin_footer();

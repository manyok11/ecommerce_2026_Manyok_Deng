<?php
require __DIR__ . '/../app/bootstrap.php';
if (is_post()) { csrf_verify(); logout_user(); flash('info', 'You have been signed out.'); }
redirect('index.php');

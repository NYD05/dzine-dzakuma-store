<?php
/*
 * AI Contribution: 0%
 * Independent Contribution: 100%
 * Estimates for this file. See README.md for the basis.
 *
 * AI-assisted sections:
 * - 
 *
 * Student input (requirements and testing, separate from coding):
 * - I selected the Authenticator sign-in flow for Studio.
 * - No independent coding claimed for this file.
 * - Built the sign-in challenge, recovery, password change, invitation and audit pages.
 */

function codeField(){
    input('Six-digit code','code','text','','inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code"');
}
function newPasswordFields(){
    input('New password','password','password','','minlength="10" maxlength="72" autocomplete="new-password"');
    echo '<p class="fine">Use 10 to 72 characters with uppercase, lowercase, a number and a symbol.</p>';
    input('Repeat new password','confirm','password','','autocomplete="new-password"');
}
?>
<section class="narrow">
<?php if ($page==='factor'): ?>
<small>Sign in · Step 2 of 2</small>
<h2><?= isset($_SESSION['setup'])?'Link Authenticator':'Verify your sign-in' ?></h2>
<?php if (isset($_SESSION['setup'])): ?>
<p>In Google Authenticator, tap + and choose Enter a setup key. Name it Dzine Dzakuma and select Time based. Keep this key private.</p>
<p class="pair"><?= e(setupText($_SESSION['setup'])) ?></p>
<?php endif ?>
<p>Enter the current code from your authenticator app. Each code lasts 30 seconds.</p>
<?php form('factor'); codeField(); button('Verify and sign in','Check this code and open your account'); ?>
</form><a href="?p=login" class="under">Start again</a>
<?php elseif ($page==='recover'): ?>
<h2>Reset password</h2><p>For customers who have already linked Authenticator. For a lost device, contact the store for identity checks.</p>
<?php form('recover'); input('Email','email','email');codeField();newPasswordFields();button('Reset password','Verify your code and replace the password'); ?>
</form><a href="?p=login" class="under">Return to sign in</a>
<?php elseif ($page==='claim'): ?>
<h2>Activate Studio</h2><p>Sign in with the invited account and enter your private invitation. You will also need your authenticator app.</p>
<?php form('claim');input('Current password','current','password','','autocomplete="current-password"');input('Private invitation','invite','password','','autocomplete="off"');button('Continue','Verify the invitation and continue to Authenticator'); ?>
</form>
<?php elseif ($page==='audit'): ?>
<a href="?p=studio" class="under">Back to Studio</a><h2>Activity log</h2>
<?php foreach(query('SELECT * FROM activity ORDER BY rowid DESC LIMIT 100') as $entry): ?>
<article><b><?= e($entry['action']) ?></b><p><?= e($entry['detail']) ?></p>
<small><?= gmdate('Y-m-d H:i',$entry['stamp']) ?> UTC · User <?= (int)$entry['actor'] ?> · <?= e($entry['address']) ?></small></article>
<?php endforeach ?>
<?php else: ?>
<h2>Account security</h2>
<?php if (!$user['secret']): ?>
<p>Link an authenticator app for two-step sign-in and password recovery. Keep a secure backup of your setup key.</p>
<?php form('enrol');input('Current password','current','password','','autocomplete="current-password"');button('Link Authenticator','Show a private setup key and confirm your first code'); ?>
</form>
<?php else: ?><p>Two-step sign-in is active. Use a fresh code from your app when changing your password.</p><?php endif ?>
<h3>Change password</h3>
<?php form('change');input('Current password','current','password','','autocomplete="current-password"'); if ($user['secret']) codeField();newPasswordFields();button('Change password','Update the password and sign out all sessions'); ?>
</form>
<?php endif ?>
</section>

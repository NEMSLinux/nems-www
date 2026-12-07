<?php
  require_once('/var/www/html/v2/inc/header.php');

  if (!nems_has_role('admin')) {
      http_response_code(403);
      die('<div style="padding:40px; color:white;">User Manager requires admin-level access.</div>');
  }

  function run_userctl(array $args, ?string $password = null): array {
      $cmd = ['/usr/bin/sudo','/usr/local/sbin/nems-userctl', ...$args];
      $spec = [0=>["pipe","w"],1=>["pipe","w"],2=>["pipe","w"]];
      $proc = proc_open($cmd, $spec, $pipes, null, null);
      if (!is_resource($proc)) return [1,'','Failed to start process'];
      if ($password !== null) { fwrite($pipes[0], $password . "\n"); }
      fclose($pipes[0]);
      $out = stream_get_contents($pipes[1]); fclose($pipes[1]);
      $err = stream_get_contents($pipes[2]); fclose($pipes[2]);
      $code = proc_close($proc);
      return [$code, trim($out), trim($err)];
  }

  function get_nems_users(): array {
      [$c,$o] = run_userctl(['list-users'], null);
      if ($c!==0) return [];
      $j = json_decode($o,true);
      return is_array($j) ? $j : [];
  }

  $roles = ['viewer', 'reporter', 'operator', 'admin', 'superadmin'];
  $sessionUser = $_SESSION['user'] ?? '';
  $msg = ''; $err = '';

  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { die('Invalid CSRF'); }
      
      $action   = $_POST['action']   ?? '';
      $username = trim($_POST['username'] ?? '');
      $role     = trim($_POST['role'] ?? '');
      $password = $_POST['password'] ?? null;
      
      $fullName = trim($_POST['full_name'] ?? '');
      $email    = trim($_POST['email'] ?? '');
      $mobile   = trim($_POST['mobile_phone'] ?? '');

      if ($action === 'create') {
          $tmpFile = tempnam(sys_get_temp_dir(), 'nems-pass-');
          chmod($tmpFile, 0600); file_put_contents($tmpFile, $password . "\n");
          [$c,$o,$e] = run_userctl(['create','--user',$username,'--role',$role,'--full-name',$fullName,'--email',$email,'--mobile',$mobile,'--password-file',$tmpFile,'--actor',$sessionUser], null);
          @unlink($tmpFile);
          if ($c === 0) $msg = "User created successfully."; else $err = $e ?: 'Operation failed.';
      } elseif ($action === 'update_profile') {
          [$c,$o,$e] = run_userctl(['update-profile','--user',$username,'--full-name',$fullName,'--email',$email,'--mobile',$mobile,'--actor',$sessionUser], null);
          if ($c === 0) $msg = "Profile updated."; else $err = $e ?: 'Operation failed.';
      } elseif ($action === 'delete') {
          [$c,$o,$e] = run_userctl(['delete','--user',$username,'--actor',$sessionUser], null);
          if ($c === 0) $msg = "User deleted."; else $err = $e;
      } elseif ($action === 'setrole') {
          [$c,$o,$e] = run_userctl(['set-role','--user',$username,'--role',$role,'--actor',$sessionUser], null);
          if ($c === 0) $msg = "Role updated."; else $err = $e;
      } elseif ($action === 'setpass') {
          $tmpFile = tempnam(sys_get_temp_dir(), 'nems-pass-');
          chmod($tmpFile, 0600); file_put_contents($tmpFile, $password . "\n");
          [$c,$o,$e] = run_userctl(['set-pass','--user',$username,'--password-file',$tmpFile,'--actor',$sessionUser], null);
          @unlink($tmpFile);
          if ($c === 0) $msg = "Password updated."; else $err = $e;
      } elseif ($action === 'regen_token') {
          [$c,$o,$e] = run_userctl(['regen-token','--user',$username,'--actor',$sessionUser], null);
          if ($c === 0) $msg = "API Token regenerated."; else $err = $e;
      }
  }

  $users = get_nems_users();
?>

<style>
    .nems-main-content { background: rgba(15, 23, 42, 0.85); backdrop-filter: blur(8px); flex-grow: 1; overflow-y: auto; }
    .um-container { padding: 40px; max-width: 1400px; margin: 0 auto; width: 100%; box-sizing: border-box; }
    .um-header { border-bottom: 1px solid var(--border-color); padding-bottom: 15px; margin-bottom: 30px; }
    .um-header h2 { margin: 0; font-size: 2rem; color: white; }
    .um-header small { color: var(--accent); font-size: 1.2rem; margin-left: 10px; }

    .um-panel { background: rgba(30, 41, 59, 0.9); border: 1px solid var(--border-color); border-radius: 6px; margin-bottom: 30px; overflow: hidden; }
    .um-panel-header { background: rgba(15, 23, 42, 0.9); padding: 15px 20px; font-weight: bold; border-bottom: 1px solid var(--border-color); }
    .um-panel-body { padding: 20px; }

    .um-table { width: 100%; border-collapse: collapse; text-align: left; }
    .um-table th { padding: 12px 20px; background: rgba(255,255,255,0.02); color: var(--text-muted); border-bottom: 2px solid var(--border-color); }
    .um-table td { padding: 15px 20px; border-bottom: 1px solid var(--border-color); vertical-align: middle; }
    .um-table tr:hover { background: rgba(255,255,255,0.05); }

    .um-badge { padding: 4px 8px; border-radius: 4px; font-size: 0.8rem; font-weight: bold; background: #334155; }
    .um-badge.success { background: var(--success); color: white; }
    .um-badge.danger { background: var(--danger); color: white; }

    .um-btn { background: #334155; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 0.85rem; margin-left: 5px; transition: background 0.2s; }
    .um-btn:hover { background: #475569; }
    .um-btn.primary { background: var(--accent); color: var(--bg-darker); }
    .um-btn.danger { background: var(--danger); color: white; }

    .um-form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 15px; }
    .um-input { width: 100%; padding: 10px; background: rgba(15, 23, 42, 0.9); border: 1px solid var(--border-color); color: white; border-radius: 4px; box-sizing: border-box; }
    .um-input:focus { outline: none; border-color: var(--accent); }

    .alert { padding: 15px; border-radius: 4px; margin-bottom: 20px; font-weight: bold; }
    .alert-success { background: rgba(16, 185, 129, 0.2); border: 1px solid var(--success); color: var(--success); }
    .alert-danger { background: rgba(239, 68, 68, 0.2); border: 1px solid var(--danger); color: var(--danger); }
    
    .um-detail-row { display: none; background: rgba(15, 23, 42, 0.5); }
    .um-detail-row td { border-bottom: 2px solid var(--border-color); }
</style>

<div class="nems-main-content">
    <div class="um-container">
        <div class="um-header"><h2>NEMS <small>User Manager</small></h2></div>

        <?php if($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>
        <?php if($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

        <!-- Active Users Table -->
        <div class="um-panel">
            <div class="um-panel-header"><i class="fa-solid fa-users"></i> Active Users</div>
            <table class="um-table">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Role</th>
                        <th>API Token</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): $uid = htmlspecialchars($u['username']); ?>
                    <tr>
                        <td><strong><?= $uid ?></strong></td>
                        <td><?= htmlspecialchars($u['full_name'] ?? '-') ?></td>
                        <td><span class="um-badge"><?= htmlspecialchars($u['role']) ?></span></td>
                        <td>
                            <?php if ($u['has_token'] ?? false): ?>
                                <span class="um-badge success">Provisioned</span>
                            <?php else: ?>
                                <span class="um-badge danger">Missing</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: right;">
                            <button class="um-btn" onclick="toggleRow('prof-<?= $uid ?>')">Profile</button>
                            <button class="um-btn" onclick="toggleRow('role-<?= $uid ?>')">Role</button>
                            <button class="um-btn" onclick="toggleRow('pass-<?= $uid ?>')">Password</button>
                            <form method="post" style="display:inline-block;" onsubmit="return confirm('Regenerate API Token?');">
                                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
                                <input type="hidden" name="action" value="regen_token">
                                <input type="hidden" name="username" value="<?= $uid ?>">
                                <button class="um-btn">Regen Token</button>
                            </form>
                            <form method="post" style="display:inline-block;" onsubmit="return confirm('Delete user?');">
                                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="username" value="<?= $uid ?>">
                                <button class="um-btn danger"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    
                    <!-- Edit Profile Row -->
                    <tr class="um-detail-row" id="prof-<?= $uid ?>">
                        <td colspan="5">
                            <form method="post" style="display:flex; gap: 15px; align-items: center;">
                                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
                                <input type="hidden" name="action" value="update_profile">
                                <input type="hidden" name="username" value="<?= $uid ?>">
                                <input type="text" name="full_name" class="um-input" placeholder="Full Name" value="<?= htmlspecialchars($u['full_name'] ?? '') ?>" style="flex:1;">
                                <input type="email" name="email" class="um-input" placeholder="Email Address" value="<?= htmlspecialchars($u['email'] ?? '') ?>" style="flex:1;">
                                <input type="text" name="mobile_phone" class="um-input" placeholder="Mobile Number" value="<?= htmlspecialchars($u['mobile_phone'] ?? '') ?>" style="flex:1;">
                                <button type="submit" class="um-btn primary">Save Profile</button>
                                <button type="button" class="um-btn" onclick="toggleRow('prof-<?= $uid ?>')">Cancel</button>
                            </form>
                        </td>
                    </tr>
                    
                    <!-- Edit Role Row -->
                    <tr class="um-detail-row" id="role-<?= $uid ?>">
                        <td colspan="5">
                            <form method="post" style="display:flex; gap: 15px; align-items: center;">
                                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
                                <input type="hidden" name="action" value="setrole">
                                <input type="hidden" name="username" value="<?= $uid ?>">
                                <span style="font-weight:bold;">Assign New Role:</span>
                                <select name="role" class="um-input" style="max-width:200px;">
                                    <?php foreach($roles as $r): ?>
                                        <option value="<?= $r ?>" <?= $r === $u['role'] ? 'selected' : '' ?>><?= $r ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="um-btn primary">Save Role</button>
                                <button type="button" class="um-btn" onclick="toggleRow('role-<?= $uid ?>')">Cancel</button>
                            </form>
                        </td>
                    </tr>
                    
                    <!-- Edit Password Row -->
                    <tr class="um-detail-row" id="pass-<?= $uid ?>">
                        <td colspan="5">
                            <form method="post" style="display:flex; gap: 15px; align-items: center;">
                                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
                                <input type="hidden" name="action" value="setpass">
                                <input type="hidden" name="username" value="<?= $uid ?>">
                                <span style="font-weight:bold;">New Password:</span>
                                <input type="password" name="password" class="um-input" placeholder="Min 12 characters" required minlength="12" style="max-width:300px;">
                                <button type="submit" class="um-btn primary">Update Password</button>
                                <button type="button" class="um-btn" onclick="toggleRow('pass-<?= $uid ?>')">Cancel</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Create User Form -->
        <div class="um-panel">
            <div class="um-panel-header"><i class="fa-solid fa-user-plus"></i> Create New User</div>
            <div class="um-panel-body">
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
                    <input type="hidden" name="action" value="create">
                    
                    <div class="um-form-grid">
                        <input type="text" name="username" class="um-input" placeholder="Username (e.g. jsmith)" required>
                        <input type="password" name="password" class="um-input" placeholder="Password (Min 12 chars)" required minlength="12">
                        <select name="role" class="um-input" required>
                            <option value="" disabled selected>Select Role...</option>
                            <?php foreach($roles as $r): ?><option value="<?= $r ?>"><?= $r ?></option><?php endforeach; ?>
                        </select>
                        <input type="text" name="full_name" class="um-input" placeholder="Full Name (Optional)">
                    </div>
                    
                    <div class="um-form-grid">
                        <input type="email" name="email" class="um-input" placeholder="Email Address (Optional)">
                        <input type="text" name="mobile_phone" class="um-input" placeholder="Mobile Number (Optional)">
                        <button type="submit" class="um-btn primary" style="padding: 10px; font-weight: bold; font-size:1rem;"><i class="fa-solid fa-check"></i> Provision User Account</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleRow(rowId) {
        // Hide all rows first to keep UI clean
        document.querySelectorAll('.um-detail-row').forEach(row => {
            if (row.id !== rowId) row.style.display = 'none';
        });
        
        // Toggle the requested row
        const target = document.getElementById(rowId);
        target.style.display = (target.style.display === 'table-row') ? 'none' : 'table-row';
    }
</script>

<?php require_once('/var/www/html/v2/inc/footer.php'); ?>

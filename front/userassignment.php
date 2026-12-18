<?php
/** Bulk User Entity Assignment - main page */

include('../../../inc/includes.php');

require_once __DIR__ . '/../inc/userassignment.class.php';

Session::checkLoginUser();
if (!PluginBulkuserentityUserassignment::canUse()) {
    Html::displayRightError();
    exit;
}

$users = PluginBulkuserentityUserassignment::getUsers();
$entities = PluginBulkuserentityUserassignment::getEntities();
$profiles = PluginBulkuserentityUserassignment::getGrantableProfiles();
$summary = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['execute_bulk_assignment'])) {
    try {
        $summary = PluginBulkuserentityUserassignment::execute(
            $_POST['users'] ?? [],
            $_POST['entities_id'] ?? 0,
            $_POST['profiles_id'] ?? 0,
            $_POST['is_recursive'] ?? 0
        );
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

Html::header(
    __('Bulk User Entity Assignment', 'bulkuserentity'),
    $_SERVER['PHP_SELF'],
    'admin',
    'pluginbulkuserentitymenu'
);

if ($error !== null) {
    echo "<div class='alert alert-danger'>" . Html::clean($error) . "</div>";
}

if ($summary !== null) {
    echo "<div class='alert alert-info'>";
    echo "<strong>" . __('Assignment results', 'bulkuserentity') . "</strong><br>";
    echo sprintf(__('Authorization added: %d', 'bulkuserentity'), (int)$summary['added']) . " &nbsp; ";
    echo sprintf(__('Authorization already existed: %d', 'bulkuserentity'), (int)$summary['existing']) . "<br>";
    echo sprintf(__('Default entity changed: %d', 'bulkuserentity'), (int)$summary['default_changed']) . " &nbsp; ";
    echo sprintf(__('Default entity already correct: %d', 'bulkuserentity'), (int)$summary['default_unchanged']) . " &nbsp; ";
    echo sprintf(__('Failed / partial: %d', 'bulkuserentity'), (int)$summary['failed']);
    echo "</div>";
    echo "<div class='table-responsive'><table class='tab_cadre_fixehov'><thead><tr><th>" . __('User', 'bulkuserentity') . "</th><th>" . __('Result', 'bulkuserentity') . "</th><th>" . __('Details', 'bulkuserentity') . "</th></tr></thead><tbody>";
    $statusLabels = [
        'success' => __('Success', 'bulkuserentity'),
        'partial' => __('Partial', 'bulkuserentity'),
        'failed'  => __('Failed', 'bulkuserentity'),
    ];
    foreach ($summary['details'] as $detail) {
        $class = $detail['status'] === 'success' ? 'success' : ($detail['status'] === 'partial' ? 'warning' : ($detail['status'] === 'failed' ? 'danger' : 'info'));
        echo "<tr class='tab_bg_1'><td>" . Html::clean($detail['user']) . "</td><td><span class='badge bg-" . $class . "'>" . Html::clean($statusLabels[$detail['status']] ?? $detail['status']) . "</span></td><td>" . Html::clean($detail['message']) . "</td></tr>";
    }
    echo "</tbody></table></div>";
}

if (count($entities) === 0 || count($profiles) === 0) {
    echo "<div class='alert alert-warning'>" . __('No accessible entity or grantable profile is available for this operation.', 'bulkuserentity') . "</div>";
}


$rand = mt_rand();
echo "<form method='post' id='bulkuserentity_form' action='" . Html::clean($_SERVER['PHP_SELF']) . "'>";
echo Html::hidden('_glpi_csrf_token', ['value' => Session::getNewCSRFToken()]);
echo "<div class='card'><div class='card-header'><h3>" . __('Bulk User Entity Assignment', 'bulkuserentity') . "</h3></div><div class='card-body'>";

// Selection controls
 echo "<div class='mb-2'><label><input type='checkbox' id='select_all_users'> " . __('Select all users', 'bulkuserentity') . "</label> <span id='selected_count' class='badge bg-secondary'>0 " . __('selected', 'bulkuserentity') . "</span></div>";
 echo "<div class='table-responsive'><table id='user_table' class='tab_cadre_fixehov table'><thead><tr>";
 echo "<th data-sort='none'>" . __('Select', 'bulkuserentity') . "</th>";
 echo "<th class='sortable' data-sort='text'>" . __('Username', 'bulkuserentity') . "</th>";
 echo "<th class='sortable' data-sort='text'>" . __('Last name', 'bulkuserentity') . "</th>";
 echo "<th class='sortable' data-sort='text'>" . __('First name', 'bulkuserentity') . "</th>";
 echo "<th class='sortable' data-sort='text'>" . __('Default entity', 'bulkuserentity') . "</th>";
 echo "<th class='sortable' data-sort='number'>" . __('Active', 'bulkuserentity') . "</th>";
 echo "</tr></thead><tbody>";
foreach ($users as $row) {
	$entityId = (int)$row['entities_id'];
	$entityName = trim((string)($entities[$entityId]['completename'] ?? ''));
	
	if ($entityId === 0 || $entityName === '') {
	    $entityName = __('Root Entity', 'bulkuserentity');
	}

    echo "<tr class='tab_bg_1'>";
    echo "<td class='center'><input type='checkbox' class='user_checkbox' name='users[]' value='" . (int)$row['id'] . "'></td>";
    echo "<td>" . Html::clean($row['name']) . "</td>";
    echo "<td>" . Html::clean($row['realname']) . "</td>";
    echo "<td>" . Html::clean($row['firstname']) . "</td>";
    echo "<td>" . Html::clean($entityName) . "</td>";
    echo "<td data-sort-value='" . (int)$row['is_active'] . "'>" . ((int)$row['is_active'] ? __('Yes', 'bulkuserentity') : __('No', 'bulkuserentity')) . "</td>";
    echo "</tr>";
}
echo "</tbody></table></div>";

// Controls
echo "<div class='row mt-3'><div class='col-md-6'><label for='entities_id' class='form-label'><strong>" . __('Target entity', 'bulkuserentity') . "</strong></label><select class='form-select' name='entities_id' id='entities_id' required><option value=''>" . __('Select an entity', 'bulkuserentity') . "</option>";
foreach ($entities as $id => $row) {
    echo "<option value='" . (int)$id . "'>" . Html::clean($row['completename']) . "</option>";
}
echo "</select></div><div class='col-md-6'><label for='profiles_id' class='form-label'><strong>" . __('Profile', 'bulkuserentity') . "</strong></label><select class='form-select' name='profiles_id' id='profiles_id' required><option value=''>" . __('Select a profile', 'bulkuserentity') . "</option>";
foreach ($profiles as $id => $row) {
    echo "<option value='" . (int)$id . "'>" . Html::clean($row['name']) . "</option>";
}
echo "</select></div></div>";
echo "<div class='mt-3'><label><input type='checkbox' name='is_recursive' value='1'> " . __('Recursive (apply to sub-entities)', 'bulkuserentity') . "</label></div>";
echo "<div class='mt-3'><button type='submit' class='btn btn-primary' name='execute_bulk_assignment' value='1' " . ((count($entities) === 0 || count($profiles) === 0) ? 'disabled' : '') . ">" . __('Execute', 'bulkuserentity') . "</button></div>";
echo "</div></div></form>";

// Client-side sorting and selection. No external libraries and no pagination.
echo "<script>
(function(){
 const table=document.getElementById('user_table');
 const all=document.getElementById('select_all_users');
 const count=document.getElementById('selected_count');
 const boxes=()=>Array.from(document.querySelectorAll('.user_checkbox'));
 function update(){count.textContent=boxes().filter(b=>b.checked).length+' " . addslashes(__('selected', 'bulkuserentity')) . "'; all.checked=boxes().length>0&&boxes().every(b=>b.checked); all.indeterminate=boxes().some(b=>b.checked)&&!all.checked;}
 all.addEventListener('change',()=>{boxes().forEach(b=>b.checked=all.checked);update();});
 boxes().forEach(b=>b.addEventListener('change',update));
 table.querySelectorAll('th.sortable').forEach((th,index)=>{
  th.style.cursor='pointer'; th.title='" . addslashes(__('Click to sort', 'bulkuserentity')) . "';
  let dir=1;
  th.addEventListener('click',()=>{
   const tbody=table.tBodies[0]; const rows=Array.from(tbody.rows); const col=index+1;
   const numeric=th.dataset.sort==='number';
   rows.sort((a,b)=>{
    const av=a.cells[col].dataset.sortValue||a.cells[col].textContent.trim();
    const bv=b.cells[col].dataset.sortValue||b.cells[col].textContent.trim();
    return numeric?(Number(av)-Number(bv))*dir:String(av).localeCompare(String(bv),undefined,{numeric:true,sensitivity:'base'})*dir;
   }); rows.forEach(r=>tbody.appendChild(r)); dir*=-1;
  });
 });
 document.getElementById('bulkuserentity_form').addEventListener('submit',function(e){
  if(!boxes().some(b=>b.checked)){e.preventDefault();alert('" . addslashes(__('Select at least one user.', 'bulkuserentity')) . "');return;}
  const entity=document.getElementById('entities_id').selectedOptions[0].text;
  const profile=document.getElementById('profiles_id').selectedOptions[0].text;
  const n=boxes().filter(b=>b.checked).length;
  if(!confirm('" . addslashes(__('Confirm applying the selected profile authorization and setting the selected entity as Default Entity for', 'bulkuserentity')) . " '+n+' user(s)?\\n\\nEntity / Default Entity: '+entity+'\\nProfile: '+profile+'\\n\\n" . addslashes(__('Existing authorizations will be preserved. Existing authorization recursion will not be changed.', 'bulkuserentity')) . "')){e.preventDefault();}
 });
 update();
})();
</script>";

Html::footer();

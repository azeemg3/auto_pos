<?php
require_once'inc.func.php';
$cm->get_header("")
?>
<body>
<div class="content-wrapper" id="loadpage">
<?php $cm->page_header(); ?>
<div class="panel panel-default">
  <div class="panel-body">
  <div class="table-responsive">
  <table class="table table-bordered table-striped" id="userTable" style="width:100%">
    <thead>
      <tr style="background:#cdcccc; box-shadow:0px 0 1px #777 inset;">
            	<th>#</th>
                <th>User Name</th>
                <th>Account Name</th>
                <th>Phone</th>
                <th>Email</th>
                <th>Status</th>
                <th>Date Created</th>
                <th>Action</th>
            </tr>
    </thead>
    <tbody></tbody>
    </table>
  </div>
</div>
<!--panel panel-default-->
	</div>
    <!--panel-body-->
</div>
<!-- container-->
<?php
$cm->get_footer("")
?>
<script>
// Server-side paged user list (DataTables). Search box: name, account name, phone or email.
window.userTable = initServerTable('#userTable', 'ajax_call/get_userList', {
  columns: [{ orderable: false, searchable: false }, null, null, null, null, null, null, { orderable: false, searchable: false }],
  language: { searchPlaceholder: 'Name, phone or email', emptyTable: 'No users yet', zeroRecords: 'No matching users found' }
});
</script>

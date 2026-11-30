<?php 
require_once'inc.func.php';
$cm->get_header("")
?>
<body onLoad="call_ajax('ajax_call/get_userList', 'form', 'get_userList')">
<div class="content-wrapper" id="loadpage">
<?php $cm->page_header(); ?>
<div class="panel panel-default">
  <div class="panel-body">
  <div class="table-responsive">
  <table class="table table-bordered table-striped">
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
    <tr>
    	<td class="load" align="center" colspan="10"></td>
    </tr>
    <tbody class="get_userList">
    	
    </tbody>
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

var call_page="";
var path="";
var comm_path="";
var page="";
/**
 * Toast notification (styles in bootstrap/css/theme.css → .ntf).
 *   notify('Account saved', 'success')            type: success | error | warning | info
 *   notify('Saved', 'success', 'Azeem Vendor was added to vendors.')   (title + message)
 */
function notify(title, type, message, ms)
{
	type = type || 'info';
	var icons = { success: 'fa-check', error: 'fa-times', warning: 'fa-exclamation', info: 'fa-info' };
	var wrap = document.querySelector('.ntf-wrap');
	if (!wrap) {
		wrap = document.createElement('div');
		wrap.className = 'ntf-wrap';
		wrap.setAttribute('aria-live', 'polite');
		document.body.appendChild(wrap);
	}
	var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
	ms = ms || (type === 'error' ? 7000 : 4000);
	var el = document.createElement('div');
	el.className = 'ntf ' + type;
	el.setAttribute('role', type === 'error' ? 'alert' : 'status');
	el.innerHTML = '<div class="ntf-ic"><i class="fa ' + (icons[type] || icons.info) + '"></i></div>' +
		'<div class="ntf-body"><div class="ntf-title">' + esc(title) + '</div>' + (message ? '<div class="ntf-msg">' + esc(message) + '</div>' : '') + '</div>' +
		'<button type="button" class="ntf-x" aria-label="Close">&times;</button><div class="ntf-bar"></div>';
	wrap.appendChild(el);
	while (wrap.children.length > 4) wrap.removeChild(wrap.firstChild);

	var bar = el.querySelector('.ntf-bar'), left = ms, started, timer;
	var close = function () { clearTimeout(timer); el.classList.remove('in'); setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 260); };
	var run = function () {
		started = Date.now(); timer = setTimeout(close, left);
		bar.style.transition = 'transform ' + left + 'ms linear'; bar.style.transform = 'scaleX(0)';
	};
	var pause = function () {
		clearTimeout(timer); left -= Date.now() - started;
		var w = bar.getBoundingClientRect().width / el.getBoundingClientRect().width;
		bar.style.transition = 'none'; bar.style.transform = 'scaleX(' + w + ')';
	};
	el.querySelector('.ntf-x').onclick = close;
	el.onmouseenter = pause;   // hover keeps it open
	el.onmouseleave = run;
	requestAnimationFrame(function () { el.classList.add('in'); requestAnimationFrame(run); });
	return el;
}

/**
 * Server-side DataTables list with the app's defaults.
 *   initServerTable('#invTable', 'ajax_call/get_invList', {columns: [...], extraData: function (d) {...}})
 * extraData adds page filters to each request; other options go straight to DataTable().
 */
function initServerTable(selector, url, opts)
{
	opts = opts || {};
	var extra = opts.extraData; delete opts.extraData;
	$.fn.dataTable.ext.errMode = 'none';
	return $(selector).on('error.dt', function (e, s) {
		var x = s.jqXHR || {};
		if (x.status === 401) { window.location = 'login'; return; }
		if (typeof notify === 'function') notify('Could not load the list', 'error', (x.responseJSON && x.responseJSON.error) || 'Please refresh the page and try again.');
	}).DataTable($.extend(true, {
		serverSide: true, processing: true, searchDelay: 400,
		pageLength: 25, lengthMenu: [10, 25, 50, 100], order: [],
		ajax: { url: url, type: 'POST', data: function (d) { if (extra) extra(d); } },
		language: { processing: '<i class="fa fa-spinner fa-spin"></i> Loading…', lengthMenu: 'Show _MENU_' }
	}, opts));
}
/** Refetch a server-side table, staying on the current page. */
function reloadServerTable(selector)
{
	if ($.fn.dataTable && $.fn.dataTable.isDataTable(selector)) $(selector).DataTable().ajax.reload(null, false);
}

function call_ajax(url, form, callDiv)
{
	path=url;
	call_page="."+callDiv;
	var form="#"+form;
	var page=1;
	$("#loader").show();
	$.ajax({
			url:path+"?page="+page,
			type:"POST",
			data:$(form).serialize(),
			cache:false,
			success: function(data)
			{
				$(call_page).html(data);
				$("#loader").hide();
			}
			
	});
}
$("table").on("click", 'ul li', function(){
	if ($(this).attr("p") === undefined) return; // not the old pager (e.g. a DataTables pager)
	page=$(this).attr("p");
	if(path!=""){
	$("#loader").show();
	}
	$.ajax({
			url:path+"?page="+page,
			type:"POST",
			data:$("#form").serialize(),
			cache:false,
			success: function(data)
			{
				$(call_page).html(data);
				$("#loader").hide();
			}
	});
});

$('li').on('click', 'li', function() {
    $('li').removeClass('active');
});
$(".clickthis").on("click", function()
{
	console.log($(this).parents("li"));
});
// create new lead
$(".createLead").on("click", function(){
	var code=$("#c_code").val();
    var mobile=$("#mobile").val();
    if(mobile=="" || mobile.length<5)
    {
        $(".empty-field").show();
		return false;
    }
   
        $.ajax({
                url:"ajax_call/createLead?mobile="+mobile+"&code="+code,
				cache:false,
                success:function(data)
                {
                   $("#primary").html(data);
				   //$("#primary").parents(".content-wrapper").find("h2").hide();
				   $(".empty-field").hide();
                }
               });
    
});


// supplier term and conditions
function s_term_c(val)
{
	$("#term-condition").modal();
	$.ajax({
		url:"lead-tabs/term-cond-proc?vendor_id="+val,
		success: function(data)
		{
			rec=data.split("~");
			$("#term-cond-head").html(rec[0]);
			$("#term-cond-det").html(rec[1]);
		}
	});
}
// empty fields 
function empty_fields(thisForm)
{
	document.getElementById(thisForm).reset();
}
//add new vendors etc
function add_acc()
{
	$("#transacc").modal({ backdrop: 'static'});
	vendor_name=$("#new-transacc input[name$='acc_name']").val();
	if(vendor_name!=""){
	$.ajax({
		url:"savetransacc",
		type:"POST",
		data:$("#new-transacc").serialize(),
		success: function(data)
		{
			rec=data.split("~");
			if(rec[0]==1)
			{
				alert("Operation Successfull!");
				document.getElementById("new-transacc").reset();
				$("#transacc").modal('hide');
				call_ajax("ajax_call/get_transacc", "", "get_transacc");
			}
			if(rec[0]==2){alert("Something Wrong With You!")}
			if(rec[0]==1062){alert("Account Already Exist...")}
		}
	});
	}
}
// update transaction account
function update_trans_acc(trans_acc_id)
{
	$("#transacc").modal({ backdrop: 'static'});
	$("#transacc input[name$='trans_acc_id']").val(trans_acc_id);
	$.ajax({
		url:"update_transacc?trans_acc_id="+trans_acc_id,
		dataType:"JSON",
		success: function(data)
		{
			$("#transacc select[name$='trans_acc_type']").val(data['trans_acc_type']);
			$("#transacc input[name$='trans_acc_name']").val(data['trans_acc_name']);
			$("#transacc select[name$='dr_cr']").val(data['dr_cr']);
			$("#transacc input[name$='trans_acc_address']").val(data['trans_acc_address']);
			$("#transacc input[name$='amount']").val(data['amount']);
		}
	});
}
// delete recoeds
function del_rec(root,type, id)
{
	 var x=confirm('Do you want to delete it?');
	if(!x)
	{
		return false;
	}
	$("#"+id).load(root+"del_rec?del_rec="+id+"&type="+type);
	$("#"+id).hide();
}
// read images url and display images
function readURL_img(input, id) {
	if (input.files && input.files[0]) {
		var reader = new FileReader();

		reader.onload = function (e) {
			$('#'+id)
				.attr('src', e.target.result)
				.width(50)
				.height(50);
		};

		reader.readAsDataURL(input.files[0]);
	}
}

 // load messages
function load_msg()
{
	$(".load-msg").load("ajax_call/load_message");
}
// show pending notification details
function pending_noti()
{
	$("#pending_noti").load("ajax_call/pending_noti");
}
function reminder_view(rem_id)
{
	$("#desk_rem_view").modal();
	$("#rem_det").load("ajax_call/get_reminder?rem_id="+rem_id);
	$("#rem_det").parent().children("h3").children("a").attr("href","create_reminder?id="+rem_id);
}
// create a funciton for editing
function edit_branch(edit_url, call_div, form, id)
{
	$("#"+call_div).modal({ backdrop: 'static' });
	path=edit_url+".php";
	if(id!=""){
	document.getElementById("branch").value="Update";
	}
	var form="#"+form;
	$.ajax({
			url:"ajax_call/"+path+"?page="+page+"&id="+id,
			type:"POST",
			data:$(form).serialize(),
			success: function(data)
			{
				rec=data.split("=");
				$("#id").val(rec[0]);
				$("#branch_name").val(rec[1]);
				$("#branch_location").val(rec[2]);
				document.getElementById("branch_logo").src="branch_logo/"+rec[3];
				$("#address").val(rec[4]);
				document.getElementById("sign_logo").src="branch_logo/"+rec[5];
				$("#branch_email").val(rec[6]);
				$("#phone_line").val(rec[7]);
				$("#mobile").val(rec[8]);
				$("#web").val(rec[9]);
				document.getElementById("email_header").src="branch_logo/"+rec[10];
				$("#msg_mask").val(rec[11]);
							
			}
	});
}
// Add  invoice numbers in sale reports
$("body").delegate( ".inv_no", "click", function() {
	$("#inv_no").modal({ backdrop: 'static' });
  	id=$(this).attr("data-id");
	type=$(this).attr("data-type");
	$("#inv_no input[name$='sale_id']").val(id);
	$("#inv_no input[name$='sale_type']").val(type);
});
function inv_no()
{
	id=$("#invForm input[name$='sale_id']").val();
	type=$("#invForm input[name$='sale_type']").val();
	$.ajax({
		url:"ajax_call/get_inv_no?type="+type+"&id="+id,
		type:"POST",
		data:$("#invForm").serialize(),
		success: function(data)
		{
			$("."+type+id).html(data);
			document.getElementById("invForm").reset();
			$("#inv_no").modal('hide');
		}
	});
}
function country()
{
	$.ajax({
		url:"ajax_call/get_countries",
		data:$("#cntryForm").serialize(),
		type:"POST",
		success: function(data)
		{
			rec=data.split("~");
			if(rec[0]==1){alert("Already Exist!"); return false;}
			else if(rec[0]==2)
			{
				alert("country Added Successfully");
				$(".get_countries").html(data);
				document.getElementById("cntryForm").reset();
			}
		}
	});
}
function city()
{
	$("#city_modal").modal({ backdrop: 'static' });
	$.ajax({
		url:"ajax_call/get_cities",
		data:$("#new-city").serialize(),
		type:"POST",
		success: function(data)
		{
			rec=data.split("~");
			if(rec[0]==1){alert("Already Exist!"); return false;}
			else if(rec[0]==2)
			{
				alert("City Added Successfully");
				$(".get_cities").html(data);
				document.getElementById("new-city").reset();
				$("#city_modal").modal('hide');
			}
		}
	});
}
// area selected
function areas()
{
	$("#area_modal").modal({ backdrop: 'static' });
	$.ajax({
		url:"ajax_call/get_areas",
		data:$("#new-area").serialize(),
		type:"POST",
		success: function(data)
		{
			rec=data.split("~");
			if(rec[0]==1){alert("Already Exist!"); return false;}
			else if(rec[0]==2)
			{
				alert("Area Added Successfully");
				$(".get_areas").html(data);
				document.getElementById("new-area").reset();
				$("#area_modal").modal('hide');
			}
		}
	});
}
// select cities country wise
function select_city(id)
{
	$("#city_id").load('ajax_call/citiesList?country_id='+id);
}
// update message api 
function update_msg_api(id)
{
	$("#myModal").modal();
	$.ajax({
		url:"ajax_call/get_message_api?id="+id,
		success: function(data)
		{
			$("#id").val(id);
			rec=data.split(',');
			$("#msg_mask").val(rec[1]);
			$("#api_id").val(rec[2]);
			$("#api_pswd").val(rec[3]);
			$("#myModal select[name$='branch']").val(rec[4]);
			$("#myModal .btn-change").val('Update');
		}
	});
}
/*==================Convert number in number_format========
function RemoveRougeChar(convertString){
        if(convertString.substring(0,1) == ","){
            return convertString.substring(1, convertString.length)                  
        }
        return convertString; 
    }
    
    $('input.number').on("keyup", function(e){
        var $this = $(this);
        var num = $this.val().replace(/[^0-9]+/g, '').replace(/,/gi, "").split("").reverse().join("");     
        var num2 = RemoveRougeChar(num.replace(/(.{3})/g,"$1,").split("").reverse().join(""));
        $this.val(num2);
});*/
///////////////////////End function 
/*===============================Transaction account actions==========*/
function trans_action()
{
	$.ajax({
		url:"get_trans_action",
		data:$("#trans_acc_form").serialize(),
		type:"POST",
		success: function(data)
		{
			var editing = !!$("#trans_acc_form [name=trans_code]").val();
			if($.trim(data)==1)
			{
				$(".success-load, .error-load").hide();
				document.getElementById("trans_acc_form").reset();
				$("#trans_acc_form [name=trans_code]").val("");
				// update the select2 boxes to the reset values without re-running their change handlers
				$("#trans_acc_form .select2").trigger("change.select2");
				$("#transaction").modal("hide");
				notify(editing ? 'Voucher updated' : 'Voucher saved', 'success', editing ? 'Your changes were saved.' : 'The entry was recorded successfully.');
			}
			else
			{
				$(".error-load").show(); $(".success-load").hide();
				var t = $.trim($("<div>").html(data).text());
				notify('Voucher not saved', 'error', (t === '2' || t === '') ? 'Please select both accounts and enter an amount.' : t);
			}
		},
		error: function()
		{
			notify('Voucher not saved', 'error', 'Could not reach the server. Please try again.');
		}
	});
}
// logout redirect to login page
function logout(red)
{
	window.location=red;
}

// remove added accommodation div
$(document).on('click','.remove',function() {
	var sum=0;
 	$(this).parents().closest(".parentRemove").remove();
	$(".total").each(function(){
				sum += +$(this).val();
			});
	$("#sub_total").val(sum);
	net_total=Number(sum)+Number($("#gst").val());
	$("#net_total").val(net_total);
	rec=$("#receive").val();
	$("#balance").val(Number(net_total)-Number(rec));
});
/*$(document).on('change','.qty',function() {
	var sum=0;
	$(".qty").each(function(){
				sum += +$(this).val();
			});
	$("#sub_total").val(sum);
	net_total=Number(sum)+Number($("#gst").val());
	$("#net_total").val(net_total);
	rec=$("#receive").val();
	$("#balance").val(Number(net_total)-Number(rec));
});*/
/* Round half away from zero to d places without float drift (2.5 x 33.33 -> 83.33, same as PHP round()). */
function round_dp(n, d)
{
	n=Number(String(n==null?'':n).replace(/,/g,''));
	if(!isFinite(n)) return 0;
	var s=n<0?-1:1, v=Math.round(+(+Math.abs(n).toPrecision(15)+'e'+d));
	return isFinite(v) ? s*(+(v+'e-'+d)) : s*Math.round(Math.abs(n)*Math.pow(10,d))/Math.pow(10,d);
}
function st()
{
	var sum=0;
	$(".total").each(function(){
		sum=round_dp(sum+round_dp($(this).val(),2),2);
	});
	$("#sub_total").val(sum.toFixed(2));
	$("#net_total").val(sum.toFixed(2));
}
$(document).on('change','.parentRemove',function() {
	var sum=0;
	g=$(this);
	$(this).each(function(){
		// decimal qty (2.5) and rate (120.50) allowed
		qty=round_dp($(this).find(".qty").val(),3);
		rate=round_dp(g.find(".rate").val(),2);
		total=round_dp(rate*qty,2);
		g.find(".total").val(total ? total.toFixed(2) : '');
	});
	st();
});
//calculate net total with gst
$("#gst").on("keyup", function(){
	sub_total=$("#sub_total").val();
	gst=$(this).val();
	$("#net_total").val(Number(sub_total)+Number(gst));
	$("#balance").val(Number(sub_total)+Number(gst));
});
$("#receive").on("keyup", function(){
	net_total=$("#net_total").val();
	rec=$(this).val();
	$("#balance").val(net_total-rec);
});
$("#discount_per").on("keyup", function(){
	sub_total=$("#sub_total").val();
	discount=Number(sub_total)*Number($(this).val()/100);
	$("#discount").val(discount);
	$("#net_total").val(Number(sub_total)-Number(discount));
});
$("#discount").on("keyup", function(){
	sub_total=$("#sub_total").val();
	dis_per=Number(sub_total)*Number($(this).val()/100);
	dis_per=Number($(this).val()/Number(sub_total)*100);
	$("#discount_per").val(dis_per.toFixed(2));
	$("#net_total").val(Number(sub_total)-Number($(this).val()));
});
// reset form
function reset_form(formName)
{
	document.getElementById(formName).reset();
}
//open any type of modal
function openModal(modalName)
{
	$("#error").hide();
	$("#loader").hide();
	$("#"+modalName).modal({backdrop: 'static'});

}
// add and update brands etc
function add_new_brands()
{
	$("#error").hide();
	$("#loader").hide();
	$.ajax({
		url:"ajax_call/brand_action",
		data:$("#form").serialize(),
		type:"POST",
		success: function(data)
		{
			rec=data.split('~');
			if(rec[0]==1)
			{
				$("#succ").show();
				$("#error").hide();
				reloadServerTable("#brandTable");
				document.getElementById("form").reset();
			}
			if(rec[0]==1062)
			{
				$("#error").show();
				$("#succ").hide();
			}
		}
	});

}
// edit brands 
function edit_brnads(id)
{
	$("#error").hide();
	$("#succ").hide();
	$("#brand").modal({backdrop: 'static'});
	$("#brand").find("button").last().text('Update');
	$.ajax({
		url:"edits/edit_brand?brand_id="+id,
		dataType:"JSON",
		success: function(data)
		{
			$("#brand input[name$='brand_id']").val(data.brand_id);
			$("#brand input[name$='brand_name']").val(data.brand_name);
		}
	});
}
//add update products etc
function add_products(formData)
{
	$.ajax({
		url:"ajax_call/product_action",
		data:$("#"+formData).serialize(),
		type:"POST",
		success: function(data)
		{
			rec=data.split('~');
			if(rec[0]==1)
			{
				alert("Operation Successfully...");
				$(".get_products").html(rec[1]);
				document.getElementById(formData).reset();
				$("#product").modal('hide');
			}
			if(rec[0]==1062)
			{
				alert("Already Exist");
			}
		}
	});
}
// edit products 
function edit_products(id)
{
	$("#product").modal({backdrop: 'static'});
	$("#product").find("button").last().text('Update');
	$.ajax({
		url:"edits/edit_product?product_id="+id,
		dataType:"JSON",
		success: function(data)
		{
			$("#product input[name$='product_id']").val(data.product_id);
			$("#product input[name$='product_name']").val(data.product_name);
			$("#product select[name$='brand_id']").val(data.brand_id);
			$("#product input[name$='exp_date']").val(data.exp_date);
			$("#product input[name$='purchase_price']").val(data.purchase_price);
			$("#product input[name$='batch']").val(data.batch);
		}
	});
}
//add new accounts
function add_new_acc(formData)
{
	var $form = $("#" + formData), $name = $form.find("[name='trans_acc_name']");
	var name = $.trim($name.val()), type = $form.find("[name='trans_acc_type']").val();
	var kind = type === 'Client' || type === 'Vendor' ? type : 'Account';
	if (!type) { notify('Select an A/C type', 'warning', 'Choose what kind of account this is (Client, Vendor, Bank…).'); $form.find("[name='trans_acc_type']").focus(); return; }
	if (!name) { notify('Name is required', 'warning', 'Enter a name for the ' + kind.toLowerCase() + '.'); $name.focus(); return; }
	var $btn = $form.find("button[onclick*='add_new_acc']"), btnHtml = $btn.html();
	if ($btn.prop('disabled')) return;  // ignore double clicks while saving
	$btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Saving…');
	$.ajax({
		url:"../ajax_call/trans_acc_action",
		type:"POST",
		data:$("#"+formData).serialize(),
		success: function(data)
		{
			var i = data.indexOf('~'), code = $.trim(i < 0 ? data : data.slice(0, i));
			if(code === '1')
			{
				var isEdit = +$form.find("input[name='trans_acc_id']").val() > 0;
				if (window.accTable) accTable.ajax.reload(null, false); else $(".get_trans_acc").html(data.slice(i + 1));
				document.getElementById(formData).reset();
				$form.find("input[name='trans_acc_id']").val(0);
				$("#transacc").modal('hide');
				notify(kind + (isEdit ? ' updated' : ' saved'), 'success', '"' + name + '" ' + (isEdit ? 'has been updated.' : 'has been added.'));
			}
			else if(code === '1062')
			{
				notify('Name already exists', 'warning', '"' + name + '" is already in your accounts. Use a different name, or edit the existing one from the list.');
				$name.focus().select();
			}
			else
			{
				notify('Could not save', 'error', code && code.length < 300 ? code : 'Something went wrong. Please try again.');
			}
		},
		error: function(xhr)
		{
			var m = (xhr.responseText || '').split('~')[0];
			notify('Could not save', 'error', m && m.length < 300 ? m : 'Server error ' + xhr.status + '. Please try again.');
		},
		complete: function()
		{
			$btn.prop('disabled', false).html(btnHtml);
		}
	});
}
//edit trans account
function edit_trans_acc(id)
{
	$("#transacc").modal({backdrop: 'static'});
	$.ajax({
		url:"../edits/edit_trans_acc?trans_acc_id="+id,
		dataType:"JSON",
		success: function(data)
		{
			$("#transacc input[name$='trans_acc_id']").val(data.trans_acc_id);
			$("#transacc select[name$='trans_acc_type']").val(data.trans_acc_type);
			$("#transacc input[name$='trans_acc_name']").val(data.trans_acc_name);
			$("#transacc select[name$='dr_cr']").val(data.dr_cr);
			$("#transacc input[name$='amount']").val(data.amount);
			$("#transacc input[name$='trans_acc_address']").val(data.trans_acc_address);
			$("#transacc input[name$='trans_acc_phone']").val(data.trans_acc_phone || '');
			$("#transacc select[name$='city_name']").val(data.city_name);
			$("#transacc select[name$='area_name']").val(data.area_name);
		}
	});
}
//add opening stock
function add_opning_stock(formData)
{
	$.ajax({
		url:"ajax_call/os_action",
		data:$("#"+formData).serialize(),
		type:"POST",
		success: function(data)
		{
			rec=data.split('~');
			if(rec[0]==1)
			{
				alert('Operation Successfully');
				reloadServerTable("#osTable");
				document.getElementById(formData).reset();
				$("#opening_stock").modal('hide');
			}
			if(rec[0]==1062)
			{
				alert("Something Wrong With Your Query");
			}
		}
	});
}
//edit opening stock
function edit_opeining_stock(id)
{
	$("#opening_stock").modal({backdrop: 'static'});
	$("#opening_stock").find(".select2").css("width","100%");
	$.ajax({
		url:"edits/edit_os?stock_id="+id,
		dataType:"JSON",
		success: function(data)
		{
			$("#opening_stock input[name$='stock_id']").val(data.stock_id);
			$("#opening_stock input[name$='rate']").val(data.rate);
			$("#opening_stock input[name$='qty']").val(data.qty);
			$("#opening_stock select[name~='product_id']").val(data.product_id);
	//console.log($("#opening_stock select[name$='product_id']").val(data.product_id).prop("selected",true));
	//$('#opening_stock .select2 option:eq(1)').prop('selected', true)
	// $('.select2 option:eq('+data.product_id+')').attr('selected', 'selected');
	// $("#opening_stock").find(".select2-selection__rendered").text($('.select2 option:eq('+data.product_id+')').text())
			$(".select2").select2();
		}
	});
}
//check previous sotkc record
// Remaining Items
$(document).on("change", ".thisProduct", function(){
	product_id=$(this).val();
	g=$(this);
	$.ajax({
		url:"ajax_call/rem_product?product_id="+product_id,
		success: function(data)
		{
			g.find(".remPro").val(data);
		}
	});
});
// create purchase invoice
function purchase_invoice()
{
	$("#loader").show();
		$.ajax({
			url:"ajax_call/p_action",
			type:"POST",
			data:$("#form").serializeArray(),
			success: function(data)
			{
				if(data==1)
				{
					$("#success-loader").modal({backdrop: 'static'});
				}
				else
				{
					$("#error-loader").modal();
				}
				$("#loader").hide();
			}
		});
}
function sale_invoice()
{
	$("#loader").show();
		$.ajax({
			url:"ajax_call/s_action",
			type:"POST",
			data:$("#form").serializeArray(),
			success: function(data)
			{
				rec=data.split('~');
				if(rec[0]==1)
				{
					$("#success-loader").modal({backdrop: 'static'});
					// $("#printInv").attr("href","print_inv?invId="+rec[1]); // thermal receipt, disabled
					$("#printInvA4").attr("href","print_inv_a4?invId="+rec[1]);
				}
				else
				{
					$("#error-loader").find("p").text(rec[0]);
					$("#error-loader").modal();
				}
				$("#loader").hide();
			}
		});
}
// sale invoice views
function sale_invoice_view(id)
{
	var show_data="";
	var tq=0;
	var st=0;
	$("#sale_invoice_view").modal();
	$.ajax({
		url:"json_views/get_sale_invoice?s_id="+id,
		dataType:"JSON",
		success: function(data)
		{
			$("#client_name").text(data[0]['all_data']['client_name']);
			for(i=0; i<data.length; i++)
			{
				show_data+="<tr>";
				 show_data+="<td>"+data[i]['all_data']['product_name']+"</td>";
				 show_data+="<td>"+data[i]['all_data']['rate']+"</td>";
				 show_data+="<td>"+data[i]['all_data']['qty']+"</td>";
				 show_data+="<td>"+data[i]['all_data']['total']+"</td>";
				show_data+="</tr>";
				tq+=Number(data[i]['all_data']['qty']);
				st+=Number(data[i]['all_data']['total']);
			}
			show_data+="<tr>";
				 show_data+="<td colspan='2' align='right'><strong>Total</strong></td>";
				 show_data+="<td align='left'><strong>"+tq+"</strong></td>";
				 show_data+="<td><strong>"+st+"</strong></td>";
			show_data+="</tr>";
			show_data+="<tr>";
				 show_data+="<td colspan='3' align='right'>Discount</td>";
				 show_data+="<td align='left'><strong>"+data[0]['discount']+"</strong></td>";
			show_data+="</tr>";
			show_data+="<tr>";
				 show_data+="<td colspan='3' align='right'>Net Total</td>";
				 show_data+="<td align='left'><strong>"+data[0]['net_total']+"</strong></td>";
			show_data+="</tr>";
			show_data+="<tr>";
				 show_data+="<td colspan='3' align='right'>Receive</td>";
				 show_data+="<td align='left'><strong>"+data[0]['receive']+"</strong></td>";
			show_data+="</tr>";
			show_data+="<tr>";
				 show_data+="<td colspan='3' align='right'>Balance</td>";
				 show_data+="<td align='left'><strong>"+data[0]['balance']+"</strong></td>";
			show_data+="</tr>";
			$(".sale_inv_view").html(show_data);
		}
	});
}
//update sale invoice
function update_sale_invoice(sId)
{
		$.ajax({
			url:"ajax_call/update_sale?sId="+sId,
			type:"POST",
			data:$("#form").serializeArray(),
			success: function(data)
			{
				var rec=data.split('~');
				if(rec[0]==1)
				{
					$("#success-loader").modal({backdrop: 'static'});
					// $("#printInv").attr("href","print_inv?invId="+rec[1]); // thermal receipt, disabled
					$("#printInvA4").attr("href","print_inv_a4?invId="+rec[1]);
				}
				else
				{
					$("#error-loader").find("p").text(data);
					$("#error-loader").modal();
				}
			}
		});
}

// purchase invoice veiw
function purchase_invoice_view(id)
{
	var show_data="";
	var tq=0;
	var st=0;
	$("#purchase_invoice_view").modal();
	$.ajax({
		url:"json_views/get_purchase_view?p_id="+id,
		dataType:"JSON",
		success: function(data)
		{
			$("#vendor_id").text(data[0]['all_data']['client_name']);
			for(i=0; i<data.length; i++)
			{
				show_data+="<tr>";
				 show_data+="<td>"+data[i]['all_data']['product_name']+"</td>";
				 show_data+="<td>"+data[i]['all_data']['rate']+"</td>";
				 show_data+="<td>"+data[i]['all_data']['qty']+"</td>";
				 show_data+="<td>"+data[i]['all_data']['total']+"</td>";
				show_data+="</tr>";
				tq+=Number(data[i]['all_data']['qty']);
				st+=Number(data[i]['all_data']['total']);
			}
			show_data+="<tr>";
				 show_data+="<td colspan='2' align='right'><strong>Total</strong></td>";
				 show_data+="<td align='left'><strong>"+tq+"</strong></td>";
				 show_data+="<td><strong>"+st+"</strong></td>";
			show_data+="</tr>";
			$(".sale_inv_view").html(show_data);
		}
	});
}
//update purchase invoice
function update_purchase_invoice(pId)
{
		$.ajax({
			url:"ajax_call/update_purchase?pId="+pId,
			type:"POST",
			data:$("#form").serializeArray(),
			success: function(data)
			{
				if(data==1)
				{
					$("#success-loader").modal({backdrop: 'static'});
				}
				else
				{
					$("#error-loader").find("p").text(data);
					$("#error-loader").modal();
				}
			}
		});
}
// new transactions
function addNew_trans()
{
	var $f = $("#trans_acc_form");
	if ($f.find("[name=trans_code]").val()) { // last opened for edit: start clean
		$f[0].reset();
		$f.find(".select2").trigger("change.select2");
	}
	$f.find("[name=trans_code]").val("");
	$(".success-load, .error-load").hide();
	$("#transaction .modal-title").text($("#transaction .modal-title").attr("data-new-title") || "New Transaction");
	$("#transaction").modal({backdrop: 'static'});
}
// Retreive tha dta accont ledger
function get_acc_ledger()
{
	var tcr=0;
	var tdr=0;
	var tbal=0;
	$("#loader").show();
	$("#get_acc_ledger_ob").html("");
	$("#get_acc_ledger").html("");
	$.ajax({
		url:"ajax_call/get_acc_ledger",
		type:"POST",
		data:$("#form").serialize(),
		dataType:"JSON",
		success: function(data)
		{
			ob="";
			for(i=0; i<data.ob.length; i++)
			{
				ob+='<tr>';
				ob+='<td colspan="3" align="right">'+data.ob[i]['trans_acc_name']+'</td>';
				ob+='<td>'+data.ob[i]['description']+'</td>';
				ob+='<td>'+data.ob[i]['debit']+'</td>';
				ob+='<td>'+data.ob[i]['credit']+'</td>';
				ob+='<td>'+data.ob[i]['balance']+'</td>';
				ob+='</tr>';
			}
			$("#get_acc_ledger_ob").html(ob);
			acc_ledger="";
			if(data.allData!="")
			{
			for(j=0; j<data.allData.length; j++)
			{
				acc_ledger+='<tr>';
				acc_ledger+='<td>'+data.allData[j]['trans_date']+'</td>';
				acc_ledger+='<td>'+data.allData[j]['voucher']+'</td>';
				acc_ledger+='<td>'+data.allData[j]['trans_acc_name']+'</td>';
				acc_ledger+='<td>'+data.allData[j]['narration']+'</td>';
				acc_ledger+='<td>'+data.allData[j]['debit']+'</td>';
				acc_ledger+='<td>'+data.allData[j]['credit']+'</td>';
				acc_ledger+='<td>'+data.allData[j]['balance']+'</td>';
				acc_ledger+='</tr>';
				tdr+=Number(data.allData[j]['debit']);
				tcr+=Number(data.allData[j]['credit']);
			}
			acc_ledger+='<tr>';
				acc_ledger+='<td colspan="4" align="right"><strong>Total</strong></td>';
				acc_ledger+='<td><strong>'+(data.total_balance.t_dr)+'</strong></td>';
				acc_ledger+='<td><strong>'+(data.total_balance.t_cr)+'</strong></td>';
				acc_ledger+='<td><strong>'+(data.total_balance.tbal)+'</strong></td>';
				acc_ledger+='</tr>';
			$("#get_acc_ledger").html(acc_ledger);
			}
			$("#loader").hide();
		},
		error: function(xhr)
		{
			$("#loader").hide();
			alert("Could not load the ledger (server error " + xhr.status + "). Please try again.");
		}
	});
}
// fetch the transaction account accordingly accoun type
$(".fetch_trans_acc").on("change", function(){
	$.ajax({
		url:"../ajax_call/search_transacc?acc_type="+$(this).val(),
		dataType:"JSON",
		success: function(data)
		{
			var sel_acc="";
			for(i=0; i<data.length; i++)
			{
				sel_acc+='<option value="'+data[i]['trans_acc_id']+'">'+data[i]['trans_acc_name']+'</option>';
			}
			$(".selected_trans_acc").html('<option value="">Select Ledger A/C</option>'+sel_acc);
		}
	});
});
$(".trans_from").on("change", function()
{
	var $to = $(".trans_to");
	// keep the To box's own account-type limit (e.g. Cash/Bank on Receipt Voucher) and placeholder
	var types = $to.attr("data-types") || "";
	var first = $to.attr("data-types") ? $to.find("option:first").text() : "Select A/C";
	$.ajax({
		url:"ajax_call/get_transacc_to",
		data:{ trans_id: $(this).val(), types: types },
		success:function(data)
		{
			var keep = $to.val();
			$to.html($("<option>", { value: "", text: first }).prop("outerHTML")+data);
			if (keep && $to.find("option[value='" + keep + "']").length) $to.val(keep);
			$to.trigger("change.select2");
		}
	});
});
//delere record
function del_rec(recId, type, path)
{
	var what = {
		saleInv: ['Delete sale invoice #' + recId + '?', 'The invoice is removed, its items go back into stock and its ledger entry is cancelled. Any returns made on it are cancelled too. This cannot be undone.', 'Delete invoice'],
		purInv:  ['Delete purchase invoice #' + recId + '?', 'The invoice is removed, its items come out of stock and its ledger entry is cancelled. This cannot be undone.', 'Delete invoice'],
		trans:   ['Cancel this transaction?', 'It will no longer count in ledgers or reports.', 'Cancel transaction'],
		area:    ['Delete this area?', 'This cannot be undone.', 'Delete area'],
		city:    ['Delete this city?', 'This cannot be undone.', 'Delete city'],
		users:   ['Delete this user?', 'They will no longer be able to log in. This cannot be undone.', 'Delete user']
	}[type] || ['Delete this record?', 'This cannot be undone.', 'Delete'];
	var row = document.getElementById(recId);

	confirmBox({ title: what[0], message: what[1], ok: what[2], danger: true }, function () {
		$.ajax({
			url: (path || '') + 'del_rec',
			data: { id: recId, type: type },
			dataType: 'json',
			success: function (r)
			{
				if (r && r.ok) {
					var $dt = row ? $(row).closest('table.dataTable') : $();
					if ($dt.length) $dt.DataTable().ajax.reload(null, false); // server-side list: refetch the page
					else if (row) $(row).fadeOut(250, function () { $(this).remove(); });
					notify('Deleted', 'success', r.msg);
				} else {
					notify('Could not delete', 'error', (r && r.msg) || 'Please try again.');
				}
			},
			error: function (xhr)
			{
				var r = xhr.responseJSON;
				notify('Could not delete', r && !r.ok ? 'warning' : 'error', (r && r.msg) || 'Server error ' + xhr.status + '. Please try again.');
			}
		});
	});
	return false;
}

/**
 * Styled confirmation dialog (replaces window.confirm). Styles: .cfm in theme.css
 *   confirmBox({title, message, ok: 'Delete', cancel: 'Cancel', danger: true}, onYes)
 */
function confirmBox(o, onYes)
{
	var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
	var last = document.activeElement;
	var $m = $('<div class="cfm" role="dialog" aria-modal="true" aria-labelledby="cfmT">' +
		'<div class="cfm-box">' +
			'<div class="cfm-ic' + (o.danger ? ' danger' : '') + '"><i class="fa ' + (o.danger ? 'fa-trash-o' : 'fa-question') + '"></i></div>' +
			'<h3 id="cfmT">' + esc(o.title || 'Are you sure?') + '</h3>' +
			(o.message ? '<p>' + esc(o.message) + '</p>' : '') +
			'<div class="cfm-act"><button type="button" class="cfm-btn" data-no>' + esc(o.cancel || 'Cancel') + '</button>' +
			'<button type="button" class="cfm-btn ' + (o.danger ? 'danger' : 'pri') + '" data-yes>' + esc(o.ok || 'OK') + '</button></div>' +
		'</div></div>').appendTo('body');
	var close = function (yes) {
		$(document).off('keydown.cfm');
		$m.removeClass('in');
		setTimeout(function () { $m.remove(); if (last && last.focus) last.focus(); }, 180);
		if (yes && onYes) onYes();
	};
	$m.on('click', function (e) { if (e.target === this) close(false); });
	$m.find('[data-no]').on('click', function () { close(false); });
	$m.find('[data-yes]').on('click', function () { close(true); });
	$(document).on('keydown.cfm', function (e) {
		if (e.key === 'Escape') close(false);
		if (e.key === 'Tab') { // keep focus inside the dialog
			var b = $m.find('button'), i = b.index(document.activeElement);
			e.preventDefault(); b.eq((i + (e.shiftKey ? -1 : 1) + b.length) % b.length).focus();
		}
	});
	requestAnimationFrame(function () { $m.addClass('in'); $m.find('[data-no]').focus(); });
}
// edit transaction
// Opens the New Transaction / voucher modal filled with an existing voucher (Transactions & voucher pages).
function edit_transaction(trans_code)
{
	var $f = $("#trans_acc_form");
	var setAcc = function (name, acc) {
		var $s = $f.find("select[name=" + name + "]");
		// the account may be outside this page's filtered list (e.g. an older voucher): add it so it shows
		if (acc.id && !$s.find("option[value='" + acc.id + "']").length) $s.append($("<option>", { value: acc.id, text: acc.name }));
		$s.val(String(acc.id)).trigger("change.select2"); // namespaced: updates select2 without reloading the To list
	};
	$.ajax({
		url:"ajax_call/get_voucher",
		data:{ trans_code: trans_code },
		dataType:"JSON",
		success: function(d)
		{
			if (!d || !d.ok) { notify('Cannot edit this voucher', 'error', (d && d.error) || ''); return; }
			$(".success-load, .error-load").hide();
			$("#transaction").modal({backdrop: 'static'});
			$f[0].reset();
			$f.find("[name=trans_code]").val(d.trans_code);
			$f.find("[name=trans_date]").val(d.trans_date);
			$f.find("select[name=vt]").val(d.vt);
			setAcc("trans_from", d.from);
			setAcc("trans_to", d.to);
			$f.find("[name=amount]").val(d.amount);
			// saved narration stays until an account is changed; if it is empty, the page's auto narration fills it
			$f.find("[name=short_address]").val(d.narration).data("manual", false).trigger("narration:loaded");
			$("#transaction .modal-title").text("Edit Voucher #" + d.serial);
		},
		error: function(x)
		{
			notify('Cannot edit this voucher', 'error', (x.responseJSON && x.responseJSON.error) || 'Please refresh the page and try again.');
		}
	});
}
// calculte net income etc
function net_income()
{
	$("#loader").show();
	$.ajax({
		url:"ajax_call/get_netincome",
		data:$("#form").serialize(),
		type:"POST",
		success: function(data)
		{
			var rec=data.split("~");
			$("#gp").text(rec[0]);
			$("#texp").text(rec[1]);
			$("#netincome").text(rec[2]);
			$("#loader").hide();
		}
	});
}
function main_menu()
{
	$.ajax({
		url:"ajax_call/get_main_menu",
		type:"POST",
		data:$("#form").serialize(),
		success: function(data)
		{
			var rec=data.split('~');
			if(rec[0]==1){alert("Already Exist");}
			else if(rec[0]==2)
			{
				alert('Record Added Successfully');
				$(".get_menu").html(rec[1]);
				document.getElementById("form").reset();
			}
		}
	});
}
function menu_cat()
{
	$.ajax({
		url:"ajax_call/get_catgories",
		type:"POST",
		data:$("#form").serialize(),
		success: function(data)
		{
			var rec=data.split('~');
			if(rec[0]==1){alert("Already Exist");}
			else if(rec[0]==2)
			{
				alert('Record Added Successfully');
				$(".get_catgories").html(rec[1]);
				document.getElementById("form").reset();
			}
		}
	});
}
$('#upload_img').submit(function(e){
    $.ajax( {
      url:"ajax_call/get_sub_catgories",
      type: 'POST',
      data: new FormData(this),
      processData: false,
      contentType: false,
	  success: function(data)
	  {
		  var rec=data.split('~');
			if(rec[0]==1){alert("Already Exist");}
			else if(rec[0]==2)
			{
				alert('Record Added Successfully');
				$(".get_sub_catgories").html(rec[1]);
				document.getElementById("form").reset();
			}
	  }
    });
    e.preventDefault();
  } );
  function product_det(product_id)
{
	$("#product-detail").modal();
	$.ajax({
		url:"ajax_call/get_product_det?product_id="+product_id,
		dataType:"JSON",
		success: function(data)
		{
			$(".product_name").text(data['product_name']);
			$(".sale_price").text(data['sale_price']);
			$(".discount_price").text(data['discount_price']);
			$(".sale_from").text(data['sale_from']);
			$(".sale_to").text(data['sale_to']);
			$(".product_size").text(data['product_size']);
			$(".product_color").text(data['product_color']);
			$(".product_quantity").text(data['product_quantity']);
			$(".product_quantity").text(data['product_quantity']);
			$(".thumb_img").html('<img src="product_images/'+data['thumb_image']+'" width="200" height="200">');
		}
	});
}
function zoom_img(imgzm)
{
	$("#slider-modal").modal();
	$(".show-img").html('<img src="sliders/'+imgzm+'" width="100%" height="500px;">');
}
function pro_size_qty()
{
	$(".product_size_qty").append('<div class="rem_size_qty"><div class="col-md-3">'+
              	'<div class="form-group">'+
                	'<input type="text" name="product_size[]" class="form-control input-sm " placeholder="Size e.g 28">'+
                '</div>'+
              '</div>'+
			  '<div class="col-md-3">'+
			  	'<div class="form-group">'+
					'<input type="text" name="product_qty[]" class="form-control input-sm" placeholder="Product Quantity">'+
				'</div>'+
			  '</div>'+
              '<div class="col-md-2">'+
                	'<div class="form-group">'+
                	'<button type="button" class="btn btn-sm btn-warning rem_size_qty">Remove</button>'+
                    '</div>'+
                '</div>'+
                '<div class="clearfix"></div>');
}
function view_order_det(id)
{
	var txt="";
	$(".order_det").modal();
	$.ajax({
		url:"ajax_call/get_order_det?id="+id,
		dataType:"JSON",
		success: function(data)
		{
			$(".order_date").text(data['billing_det']['order_date']);
			$(".bill_name").text(data['billing_det']['first_name']+' '+ data['billing_det']['last_name']);
			$(".order_status").text(data['billing_det']['status']);
			$(".order_email").text(data['billing_det']['email']);
			$(".shipping_add").text(data['billing_det']['address']);
			myobj=data['order_det']['arrayInArray'];
			for(i in myobj)
			{
				txt+='<tr>';
				txt+='<td>'+myobj[i]['product_name']+' ('+myobj[i]['product_size']+')</td>';
				txt+='<td>'+myobj[i]['product_qty']+'</td>';
				txt+='<td>'+myobj[i]['price']+'</td>';
				txt+='</tr>';
			}
			txt+='<tr><td colspan="3" align="right"><strong>Total</strong>: '+data['billing_det']['total_amount']+'</td></tr>';
			$(".get_order_det").html(txt);
			$(".order_action_id").val(data['billing_det']['billing_id']);
			var myCheckbox = document.getElementsByName("order_status");
			  Array.prototype.forEach.call(myCheckbox,function(el){
				el.checked = false;
			  });
			$("."+data['billing_det']['status']).prop("checked", true);
		}
	});
}
// chnage the status of the given order
function order_action(status)
{
  x=confirm('Are you Sure');
  if(!x)
  {
  	return false;
  }
  var myCheckbox = document.getElementsByName("order_status");
  Array.prototype.forEach.call(myCheckbox,function(el){
  	el.checked = false;
  });
  status.checked = true;
  billing_id=$(".order_action_id").val();
  $.ajax({
  		url:"ajax_call/get_order_action?billing_id="+billing_id+"&status="+$(status).val(),
  		success:function(data)
  		{
  		 $("#"+billing_id).find(".orStatus").text($(status).val());
		 $(".order_det").modal('hide');
  		}
  });
  
}

function rem_balance(thisVal)
{
	$.ajax({
		url:"ajax_call/rem_balance?cId="+thisVal,
		success:function(data)
		{
			$("#rem_bal").val(data);
		}
	});
}







/*
 * Row "Actions" dropdowns (inc.func.php action_menu): list tables sit inside scrolling
 * .table-responsive wrappers that would clip the menu, so while open it is positioned
 * against the viewport, opening upward when there is no room below.
 */
$(document).on('shown.bs.dropdown', '.act-menu', function () {
	var $m = $(this).children('.dropdown-menu'), b = $(this).children('.btn')[0].getBoundingClientRect();
	$m.css({ position: 'fixed', top: 0, left: 0, right: 'auto', bottom: 'auto' });
	var w = $m.outerWidth(), h = $m.outerHeight();
	var top = (b.bottom + 4 + h > window.innerHeight && b.top - 4 - h > 0) ? b.top - 4 - h : b.bottom + 4;
	$m.css({ top: top, left: Math.max(8, Math.min(b.right - w, window.innerWidth - w - 8)) });
}).on('hidden.bs.dropdown', '.act-menu', function () {
	$(this).children('.dropdown-menu').css({ position: '', top: '', left: '', right: '', bottom: '' });
});
// Close an open row menu when the page or a table scrolls (a fixed menu would otherwise float away).
window.addEventListener('scroll', function () {
	$('.act-menu.open > .dropdown-toggle').dropdown('toggle');
}, true);

<?php $pageTitle='Winners';require '../includes/header.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $action=post('action','edit');
    $db=db();
    if($action==='create'){
        $name=post('public_display_name');$grant=(int)post('grant_type_id');$status=valid_enum(post('status'),['Approved','Awarded','Processing','Completed'],'Approved');$note=post('success_note');$date=post('award_date')?:null;$public=isset($_POST['is_public'])?1:0;
        try{
            if($name===''||!$grant)throw new RuntimeException('A name and grant program are required.');
            $image=null;$upload=save_public_upload($_FILES['public_image']??[],'winners');if($upload)$image=$upload['path'];
            $admin=(int)$_SESSION['admin_id'];
            $s=$db->prepare('INSERT INTO winners(application_id,grant_type_id,public_display_name,status,award_date,success_note,public_image,is_public,created_by) VALUES (NULL,?,?,?,?,?,?,?,?)');
            $s->bind_param('isssssii',$grant,$name,$status,$date,$note,$image,$public,$admin);
            $s->execute();
            audit($admin,'Winner added','winner',(int)$db->insert_id);
            flash('success','Winner added.');
        }catch(Throwable $e){flash('danger',$e->getMessage());}
        redirect('admin/winners/index.php');
    }
    if($action==='delete'){
        $id=(int)post('id');
        $s=$db->prepare('SELECT public_image FROM winners WHERE id=?');$s->bind_param('i',$id);$s->execute();$row=$s->get_result()->fetch_assoc();
        if($row){$d=$db->prepare('DELETE FROM winners WHERE id=?');$d->bind_param('i',$id);$d->execute();if($row['public_image'])@unlink(ROOT_PATH.'/'.$row['public_image']);audit((int)$_SESSION['admin_id'],'Winner deleted','winner',$id);flash('success','Winner deleted.');}
        redirect('admin/winners/index.php');
    }
    $id=(int)post('id');$public=isset($_POST['is_public'])?1:0;$name=post('public_display_name');$status=valid_enum(post('status'),['Approved','Awarded','Processing','Completed'],'Approved');$note=post('success_note');$date=post('award_date')?:null;
    $s=$db->prepare('UPDATE winners SET public_display_name=?,status=?,success_note=?,award_date=?,is_public=? WHERE id=?');
    $s->bind_param('ssssii',$name,$status,$note,$date,$public,$id);$s->execute();
    audit((int)$_SESSION['admin_id'],'Winner edited','winner',$id);
    flash('success','Winner updated.');
    redirect('admin/winners/index.php');
}
$grants=db()->query('SELECT id,name FROM grant_types ORDER BY name')->fetch_all(MYSQLI_ASSOC);
$rows=db()->query('SELECT w.*,g.name grant_name FROM winners w JOIN grant_types g ON g.id=w.grant_type_id ORDER BY w.id DESC')->fetch_all(MYSQLI_ASSOC);
?><h1>Winners</h1>
<p>Publication is opt-in. Review the display name and note before making a record public.</p>
<h2 class="h5 mt-4">Add a winner</h2>
<form method="post" enctype="multipart/form-data" class="card p-3 mb-4"><?=csrf_field()?><input type="hidden" name="action" value="create">
<div class="row g-2">
<div class="col-lg-3"><label class="form-label">Public name</label><input required class="form-control" name="public_display_name"></div>
<div class="col-lg-3"><label class="form-label">Grant</label><select required name="grant_type_id" class="form-select"><option value="">Choose…</option><?php foreach($grants as $g):?><option value="<?=$g['id']?>"><?=e($g['name'])?></option><?php endforeach?></select></div>
<div class="col-lg-2"><label class="form-label">Status</label><select name="status" class="form-select"><?php foreach(['Approved','Awarded','Processing','Completed'] as $x):?><option><?=$x?></option><?php endforeach?></select></div>
<div class="col-lg-2"><label class="form-label">Award date</label><input type="date" name="award_date" class="form-control"></div>
<div class="col-lg-2"><label class="form-label">Photo (optional)</label><input type="file" name="public_image" accept="image/jpeg,image/png,image/webp" class="form-control"></div>
</div>
<div class="row g-2 mt-1"><div class="col-lg"><label class="form-label">Public note</label><input name="success_note" class="form-control" maxlength="600"></div><div class="col-lg-auto d-flex align-items-end gap-2"><label><input type="checkbox" name="is_public"> Public</label><button class="btn btn-primary">Add winner</button></div></div>
</form>
<h2 class="h5">All winners</h2>
<?php foreach($rows as $w):?><form method="post" class="card p-3 mb-3"><?=csrf_field()?><input type="hidden" name="id" value="<?=$w['id']?>"><div class="row g-2 align-items-end"><div class="col-lg-3"><label class="form-label">Public name</label><input required class="form-control" name="public_display_name" value="<?=e($w['public_display_name'])?>"></div><div class="col-lg-2"><label class="form-label">Grant</label><input class="form-control" value="<?=e($w['grant_name'])?>" disabled></div><div class="col-lg-2"><label class="form-label">Status</label><select name="status" class="form-select"><?php foreach(['Approved','Awarded','Processing','Completed'] as $x):?><option <?=$w['status']===$x?'selected':''?>><?=$x?></option><?php endforeach?></select></div><div class="col-lg-2"><label class="form-label">Award date</label><input type="date" name="award_date" value="<?=e((string)$w['award_date'])?>" class="form-control"></div><div class="col-lg"><label class="form-label">Public note</label><input name="success_note" value="<?=e((string)$w['success_note'])?>" class="form-control" maxlength="600"></div><div class="col-lg-auto d-flex gap-2"><label><input type="checkbox" name="is_public" <?=$w['is_public']?'checked':''?>> Public</label><button name="action" value="edit" class="btn btn-primary">Save</button><button name="action" value="delete" formnovalidate class="btn btn-outline-danger" onclick="return confirm('Delete this winner?')"><i class="fa-solid fa-trash"></i></button></div></div></form><?php endforeach?>
<?php require '../includes/footer.php';?>

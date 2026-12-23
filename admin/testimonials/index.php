<?php $pageTitle='Testimonials';require '../includes/header.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $action=post('action','create');
    $db=db();
    if($action==='delete'){
        $id=(int)post('id');
        $s=$db->prepare('SELECT media_path FROM testimonials WHERE id=?');$s->bind_param('i',$id);$s->execute();$row=$s->get_result()->fetch_assoc();
        if($row){
            $d=$db->prepare('DELETE FROM testimonials WHERE id=?');$d->bind_param('i',$id);$d->execute();
            if($row['media_path'])@unlink(ROOT_PATH.'/'.$row['media_path']);
            audit((int)$_SESSION['admin_id'],'Testimonial deleted','testimonial',$id);
            flash('success','Testimonial deleted.');
        }
        redirect('admin/testimonials/index.php');
    }
    if($action==='toggle'){
        $id=(int)post('id');
        $t=$db->prepare('UPDATE testimonials SET is_active=1-is_active WHERE id=?');$t->bind_param('i',$id);$t->execute();
        audit((int)$_SESSION['admin_id'],'Testimonial toggled','testimonial',$id);
        redirect('admin/testimonials/index.php');
    }
    $name=post('person_name');$heading=post('heading');$summary=post('summary');$video=post('video_url');$grant=(int)post('grant_type_id')?:null;
    try{
        $mediaPath=null;$type='youtube';
        $upload=save_public_upload($_FILES['media_file']??[],'testimonials');
        if($upload){
            $mediaPath=$upload['path'];
            $type=$upload['is_video']?'mp4':'image';
        }elseif($video!==''){
            if(!filter_var($video,FILTER_VALIDATE_URL))throw new RuntimeException('Enter a valid video URL or upload a file.');
            $type=str_contains($video,'vimeo')?'vimeo':(str_contains($video,'youtu')?'youtube':'mp4');
        }else{
            throw new RuntimeException('Provide a video URL or upload an image/video file.');
        }
        $videoUrl=$mediaPath?null:$video;
        $s=$db->prepare('INSERT INTO testimonials(person_name,heading,summary,media_path,video_url,video_type,grant_type_id) VALUES (?,?,?,?,?,?,?)');
        $s->bind_param('ssssssi',$name,$heading,$summary,$mediaPath,$videoUrl,$type,$grant);
        $s->execute();
        audit((int)$_SESSION['admin_id'],'Testimonial created','testimonial',(int)$db->insert_id);
        flash('success','Testimonial added.');
    }catch(Throwable $e){
        flash('danger',$e->getMessage());
    }
    redirect('admin/testimonials/index.php');
}
$grants=db()->query('SELECT id,name FROM grant_types ORDER BY name')->fetch_all(MYSQLI_ASSOC);
$rows=db()->query('SELECT * FROM testimonials ORDER BY id DESC')->fetch_all(MYSQLI_ASSOC);
?><h1>Testimonials</h1>
<p>Add a testimony with an uploaded photo or video, or link an external YouTube/Vimeo/MP4 video.</p>
<form method="post" enctype="multipart/form-data" class="card p-4 mb-4"><?=csrf_field()?><input type="hidden" name="action" value="create">
<div class="row g-3">
<div class="col-md"><label class="form-label">Person</label><input required name="person_name" class="form-control"></div>
<div class="col-md"><label class="form-label">Heading</label><input required name="heading" class="form-control"></div>
<div class="col-md"><label class="form-label">Grant</label><select name="grant_type_id" class="form-select"><option value="">None</option><?php foreach($grants as $g):?><option value="<?=$g['id']?>"><?=e($g['name'])?></option><?php endforeach?></select></div>
</div>
<label class="form-label mt-2">Summary / testimony text</label><textarea required name="summary" class="form-control" maxlength="600"></textarea>
<div class="row g-3 mt-1">
<div class="col-md"><label class="form-label">Upload image or video</label><input type="file" name="media_file" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" class="form-control"><small class="text-secondary">JPG, PNG, WEBP, MP4, or WEBM. Up to 40MB.</small></div>
<div class="col-md"><label class="form-label">…or a YouTube / Vimeo / MP4 URL</label><input type="url" name="video_url" class="form-control" placeholder="https://"></div>
</div>
<button class="btn btn-primary mt-3">Add testimonial</button></form>
<div class="table-responsive"><table class="table align-middle"><tr><th>Media</th><th>Person</th><th>Heading</th><th>Type</th><th>Active</th><th></th></tr><?php foreach($rows as $r):?><tr>
<td><?php if($r['media_path']&&$r['video_type']==='image'):?><img src="<?=e(url($r['media_path']))?>" alt="" style="width:70px;height:50px;object-fit:cover" class="rounded"><?php elseif($r['media_path']):?><video src="<?=e(url($r['media_path']))?>" style="width:70px;height:50px;object-fit:cover" class="rounded" muted></video><?php else:?><i class="fa-solid fa-video text-secondary fs-4"></i><?php endif?></td>
<td><?=e($r['person_name'])?></td><td><?=e($r['heading'])?></td><td><?=e($r['video_type'])?></td>
<td><form method="post" class="d-inline"><?=csrf_field()?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="btn btn-sm <?=$r['is_active']?'btn-success':'btn-outline-secondary'?>"><?=$r['is_active']?'Yes':'No'?></button></form></td>
<td><form method="post" class="d-inline" onsubmit="return confirm('Delete this testimonial?')"><?=csrf_field()?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button></form></td>
</tr><?php endforeach?></table></div>
<?php require '../includes/footer.php';?>

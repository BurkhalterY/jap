<?php defined('BASEPATH') OR exit('No direct script access allowed');?>
<div class="text-center">
	<h1><?=html_escape($kanji->meaning)?></h1>

	<div class="full-inline">
		<span class="big-kanji"><?=html_escape($kanji->kanji)?></span><br>
		<img src="<?=base_url('medias/tracings/'.$tracing)?>" alt="<?=html_escape($kanji->meaning)?>" /><br>
	</div>

	<form action="<?=base_url('revision/validate_trace/'.$route.'/0')?>" method="post" class="d-inline">
		<input type="hidden" name="<?=html_escape($this->security->get_csrf_token_name())?>" value="<?=html_escape($this->security->get_csrf_hash())?>">
		<button type="submit" class="btn btn-danger"><?=$this->lang->line('btn_error')?></button>
	</form>
	<form action="<?=base_url('revision/validate_trace/'.$route.'/1')?>" method="post" class="d-inline">
		<input type="hidden" name="<?=html_escape($this->security->get_csrf_token_name())?>" value="<?=html_escape($this->security->get_csrf_hash())?>">
		<button type="submit" class="btn btn-success"><?=$this->lang->line('btn_correct')?></button>
	</form>
</div>
<?php defined('BASEPATH') OR exit('No direct script access allowed');?>
<div class="text-center">
	<h1><?=html_escape($kanji->kanji)?></h1>

	<div id="form">
		<input type="text" id="your-answer" class="form-control form-custom" onkeydown="enter(event)" autofocus><br>
		<button type="button" id="back" class="btn btn-primary" onclick="window.location.href='<?=base_url('revision')?>'"><?=$this->lang->line('btn_back')?></button>
		<button type="button" id="new" class="btn btn-primary" onclick="location.reload();">↺</button>
		<button type="button" id="save" class="btn btn-success" onclick="validate()"><?=$this->lang->line('btn_validate')?></button>
	</div>
	<div id="validate" style="display: none;">
		<span>
			<?=$this->lang->line('meaning')?> : <strong><?=html_escape($kanji->meaning)?></strong><br>
			<?php if(!empty($kanji->kanas)){ ?><?=$this->lang->line('kanas')?> : <strong><?=html_with_br($kanji->kanas)?></strong><br><?php } ?>
			<?=$this->lang->line('your_answer')?> : <strong id="answer"></strong><br>
		</span>
		<form action="<?=base_url('revision/validate_translate/'.$kanji->id.'/0')?>" method="post" class="d-inline">
			<input type="hidden" name="<?=html_escape($this->security->get_csrf_token_name())?>" value="<?=html_escape($this->security->get_csrf_hash())?>">
			<button type="submit" id="btn-error" class="btn btn-danger"><?=$this->lang->line('btn_error')?></button>
		</form>
		<form action="<?=base_url('revision/validate_translate/'.$kanji->id.'/1')?>" method="post" class="d-inline">
			<input type="hidden" name="<?=html_escape($this->security->get_csrf_token_name())?>" value="<?=html_escape($this->security->get_csrf_hash())?>">
			<button type="submit" id="btn-correct" class="btn btn-success"><?=$this->lang->line('btn_correct')?></button>
		</form>
	</div>

	<script>
		function enter(e) {
			if (e.keyCode === 13 && $('#your-answer').val() != "") {
				validate();
			}
		}

		function validate() {
			$('#form').hide(400);
			$('#validate').show(400);

			let answer = $('#your-answer').val();
			$('#answer').text(answer);
		}
	</script>
</div>
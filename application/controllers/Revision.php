<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Revision extends MY_Controller {

	public function __construct() {
		parent::__construct();
		$this->load->model(array('category_model', 'serie_model', 'kanji_model'));
	}

	public function index() {
		$data = ['title' => $this->lang->line('title_revision')];
		$this->display_view('revision/index', $data);
	}

	public function selection() {
		$this->category_model->order_by('order_by');
		$data = ['title' => $this->lang->line('title_choice_words')];
		$data['categories'] = $this->category_model->get_all();
		$this->display_view('revision/selection', $data);
	}

	public function selection_ajax($id) {
		$this->serie_model->order_by('order_by');
		$data['series'] = $this->serie_model->get_many_by('fk_category', $id);
		foreach ($data['series'] as $serie) {
			$this->kanji_model->order_by('kanji_order');
			$serie->kanjis = $this->kanji_model->get_many_by('fk_serie', $serie->id);
		}
		$this->load->view('revision/selection_ajax', $data);
	}

	public function trace() {
		$data = ['title' => $this->lang->line('write_kanjis')];
		if(array_key_exists('to_train', $_SESSION) && count($_SESSION['to_train']) > 0){
			$data['kanji'] = $this->kanji_model->get(array_rand($_SESSION['to_train']));
			$this->display_view('revision/trace', $data);
		} else {
			redirect(base_url('revision/selection'));
		}
	}

	const MAX_IMAGE_BYTES = 2097152; // 2 MiB of decoded PNG
	const MAX_JSON_BYTES = 2097152;  // 2 MiB of JSON

	public function post_trace() {
		if(!$this->require_post())
			return;

		// The id is used in file names: only accept an existing kanji's integer id
		$raw_id = (string) $this->input->post('id');
		if(!ctype_digit($raw_id))
			return show_error('Invalid request', 400);
		$id = (int) $raw_id;
		if(!$this->kanji_model->get($id))
			return show_error('Invalid request', 400);

		// Image: must be a base64 PNG data URL that decodes to a real PNG
		$image = (string) $this->input->post('image');
		$prefix = 'data:image/png;base64,';
		if(strncmp($image, $prefix, strlen($prefix)) !== 0
			|| strlen($image) > strlen($prefix) + (int) ceil(self::MAX_IMAGE_BYTES * 4 / 3) + 4)
			return show_error('Invalid image', 400);
		$png = base64_decode(substr($image, strlen($prefix)), true);
		if($png === false || strlen($png) > self::MAX_IMAGE_BYTES
			|| strncmp($png, "\x89PNG\r\n\x1a\n", 8) !== 0) // PNG signature
			return show_error('Invalid image', 400);
		$info = @getimagesizefromstring($png);
		if($info === false || $info[2] !== IMAGETYPE_PNG)
			return show_error('Invalid image', 400);

		// JSON: must parse, and is re-encoded so only clean JSON is stored
		$json = (string) $this->input->post('json');
		if(strlen($json) > self::MAX_JSON_BYTES)
			return show_error('Invalid data', 400);
		$positions = json_decode($json, true);
		if(!is_array($positions))
			return show_error('Invalid data', 400);
		$json = json_encode($positions);

		$d = date('Ymd-His');
		$month = date('Y-m');

		$this->write_unique_file(FCPATH.'medias/tracings/'.$month, $id.'_'.$d, 'png', $png);
		$this->write_unique_file(FCPATH.'medias/json/'.$month, $id.'_'.$d, 'json', $json);

		redirect('revision/validate_trace/'.$id.'/'.$d);
	}

	private function write_unique_file($dir, $basename, $extension, $content) {
		if(!is_dir($dir))
			mkdir($dir, 0755, true);

		$name = $basename.'.'.$extension;
		$i = 0;
		while(is_file($dir.'/'.$name)){
			$i++;
			$name = $basename.'('.$i.').'.$extension;
		}
		file_put_contents($dir.'/'.$name, $content, LOCK_EX);
	}

	public function validate_trace($id, $date, $correct = null) {
		$id = (int) $id;
		$data = ['title' => $this->lang->line('write_kanjis')];
		$data['kanji'] = $this->kanji_model->get($id);
		if(!$data['kanji'])
			return show_404();

		if(is_null($correct)){
			$data['tracing'] = date('Y-m').'/'.$id.'_'.$date.'.png';
			$data['route'] = $id.'/'.$date;
			$this->display_view('revision/validate_trace', $data);
		} else {
			// Changes the session: POST only, so the CSRF token is checked
			if(!$this->require_post())
				return;
			if($correct == 1){
				unset($_SESSION['to_train'][$id]);
			}
			redirect('revision/trace');
		}
	}

	public function translate() {
		$data = ['title' => $this->lang->line('translate')];
		if(array_key_exists('to_train', $_SESSION) && count($_SESSION['to_train']) > 0){
			$data['kanji'] = $this->kanji_model->get(array_rand($_SESSION['to_train']));
			$this->display_view('revision/translate', $data);
		} else {
			redirect(base_url('revision/selection'));
		}
	}

	public function validate_translate($id, $correct = null) {
		if(!$this->require_post())
			return;
		if(!is_null($correct) && $correct == 1){
			unset($_SESSION['to_train'][(int) $id]);
		}
		redirect('revision/translate');
	}

	public function add_kanji_to_train($id, $active = null) {
		if(!$this->require_post())
			return;
		$id = (int) $id;
		// Only store ids of kanjis that exist, so the session cannot be filled with junk
		if(boolval($active) && !$this->kanji_model->get($id))
			return show_404();
		$this->set_kanji_to_train($id, $active);
	}

	public function add_serie_to_train($id, $active = null) {
		if(!$this->require_post())
			return;
		$kanjis = $this->kanji_model->get_many_by('fk_serie', (int) $id);
		foreach ($kanjis as $kanji) {
			$this->set_kanji_to_train($kanji->id, $active);
		}
	}

	private function set_kanji_to_train($id, $active) {
		if(boolval($active)){
			$_SESSION['to_train'][$id] = true;
		} else if(isset($_SESSION['to_train'][$id])){
			unset($_SESSION['to_train'][$id]);
		}
	}

	private function require_post() {
		if($this->input->method() === 'post')
			return true;
		show_error('Method not allowed', 405);
		return false;
	}
}

<?php
/**
 * Minimal meta box rendering and saving for the dealer fields defined in fields.php.
 *
 * Supported field keys: id, type, name, class, attributes.
 * Supported types: text, email, url, number, tel, hidden and textarea; anything else renders as text.
 * Each value is stored as a single post meta entry keyed by the field id.
 */

add_action('add_meta_boxes', 'effdf_register_metaboxes');
add_action('save_post', 'effdf_save_metaboxes');

function effdf_register_metaboxes()
{
	foreach (effdf_get_dealer_metaboxes() as $box) {
		add_meta_box(
			$box['id'],
			$box['title'],
			'effdf_render_metabox',
			$box['post_types'],
			isset($box['context']) ? $box['context'] : 'advanced',
			isset($box['priority']) ? $box['priority'] : 'default',
			$box
		);
	}
}

function effdf_metabox_nonce_name($box)
{
	return 'effdf_nonce_' . $box['id'];
}

function effdf_render_metabox($post, $metabox)
{
	$box = $metabox['args'];
	$rows = '';

	wp_nonce_field('effdf_save_' . $box['id'], effdf_metabox_nonce_name($box));

	foreach ($box['fields'] as $field) {
		$input = effdf_render_metabox_input($field, get_post_meta($post->ID, $field['id'], true));

		// Hidden fields have no label, so they are output outside of the table.
		if ($field['type'] === 'hidden') {
			echo $input;
			continue;
		}

		$rows .= '<tr class="' . esc_attr(isset($field['class']) ? $field['class'] : '') . '">';
		$rows .= '<th scope="row"><label for="' . esc_attr($field['id']) . '">' . esc_html($field['name']) . '</label></th>';
		$rows .= '<td>' . $input . '</td>';
		$rows .= '</tr>';
	}

	echo '<table class="form-table" role="presentation">' . $rows . '</table>';
}

function effdf_render_metabox_input($field, $value)
{
	$attributes = '';
	if (!empty($field['attributes'])) {
		foreach ($field['attributes'] as $name => $attribute_value)
			$attributes .= ' ' . esc_attr($name) . '="' . esc_attr($attribute_value) . '"';
	}

	$id = esc_attr($field['id']);

	if ($field['type'] === 'textarea')
		return '<textarea class="large-text" rows="4" id="' . $id . '" name="' . $id . '"' . $attributes . '>' . esc_textarea($value) . '</textarea>';

	$type = in_array($field['type'], array('email', 'url', 'number', 'tel', 'hidden'), true) ? $field['type'] : 'text';

	return '<input class="large-text" type="' . $type . '" id="' . $id . '" name="' . $id . '" value="' . esc_attr($value) . '"' . $attributes . ' />';
}

function effdf_sanitize_metabox_value($field, $value)
{
	if (!is_string($value))
		return '';

	switch ($field['type']) {
		case 'email':
			return sanitize_email($value);
		case 'url':
			return esc_url_raw($value);
		case 'textarea':
			return sanitize_textarea_field($value);
		default:
			return sanitize_text_field($value);
	}
}

function effdf_save_metaboxes($post_id)
{
	if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
		return;

	if (wp_is_post_revision($post_id) || !current_user_can('edit_post', $post_id))
		return;

	foreach (effdf_get_dealer_metaboxes() as $box) {
		$nonce_name = effdf_metabox_nonce_name($box);

		if (!in_array(get_post_type($post_id), (array) $box['post_types'], true))
			continue;

		if (!isset($_POST[$nonce_name]) || !wp_verify_nonce($_POST[$nonce_name], 'effdf_save_' . $box['id']))
			continue;

		foreach ($box['fields'] as $field) {
			if (!isset($_POST[$field['id']]))
				continue;

			$value = effdf_sanitize_metabox_value($field, wp_unslash($_POST[$field['id']]));

			if ($value === '')
				delete_post_meta($post_id, $field['id']);
			else
				update_post_meta($post_id, $field['id'], wp_slash($value));
		}
	}
}

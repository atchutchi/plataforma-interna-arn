<?php
/**
 * Cover selector for a notice version.
 *
 * @package ArnIntranet
 */

use Arn\Intranet\Communications\NoticeContent;

$selected_cover = $fields['cover'] ?? '';
?>
<select id="f112-cover" name="cover">
	<option value="">AutomÃ¡tica (ImageGen)</option>
	<?php foreach ( NoticeContent::COVERS as $slug => $label ) : ?>
		<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $selected_cover, $slug ); ?>><?php echo esc_html( $label ); ?></option>
	<?php endforeach; ?>
</select>

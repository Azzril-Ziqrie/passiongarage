<div class="link-row">
  <input class="form-input" name="links[{{ $i }}][label]" value="{{ $link['label'] ?? '' }}" maxlength="60" placeholder="Title" aria-label="Link title" required>
  <input class="form-input" name="links[{{ $i }}][url]" value="{{ $link['url'] ?? '' }}" maxlength="500" placeholder="https://" aria-label="Link address" required>
  <div class="link-tools">
    <label><input type="checkbox" name="links[{{ $i }}][active]" value="1" @checked(!empty($link['active']))> Show</label>
    <button type="button" data-move="up" aria-label="Move up">↑</button>
    <button type="button" data-move="down" aria-label="Move down">↓</button>
    <button type="button" data-move="remove" aria-label="Remove link">✕</button>
  </div>
</div>

<div class="adm-form-grid">
    <div class="adm-form-group full">
        <label>SEO Title <small class="adm-label-note">Browser tab & Google</small></label>
        <input name="seo_title" class="adm-form-control" value="{{ old('seo_title', $c['seo']['title'] ?? '') }}">
    </div>
    <div class="adm-form-group full">
        <label>SEO Description</label>
        <textarea name="seo_description" class="adm-form-control" rows="2">{{ old('seo_description', $c['seo']['meta_description'] ?? '') }}</textarea>
    </div>
</div>

// From the repository root, install isolated test dependencies with
// npm install --prefix tests/js --no-save jquery@3.7.1 jsdom@29.1.1
// Run with node --test tests/js/edit-video.test.cjs (Node 22.13+).
const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { JSDOM } = require('jsdom');
const jquery = require('jquery');

for (const file of ['edit-video.js', 'edit-video.min.js']) {
    const script = fs.readFileSync(path.join(__dirname, '../../assets/js/frontend', file), 'utf8');

    function setup(t) {
        const dom = new JSDOM(`<form class="edit-video-form">
            <select id="video_choice"><option>video_file</option><option>video_url</option><option>video_embed</option></select>
            <div class="form-row form-field hide show_if_video_file">
                <input class="upload_video_id"><a class="masvideos_upload_video_button"></a>
                <a class="masvideos_remove_video_button"></a>
            </div>
            <div class="form-field hide show_if_video_url"></div>
            <div class="form-field hide show_if_video_embed"></div>
            <p class="form-row form-field form-row-image_id">
                <input class="upload_image_id"><img class="upload_image_preview" data-placeholder-src="placeholder.jpg">
                <a class="masvideos_upload_image_button"></a><a class="masvideos_remove_image_button"></a>
            </p>
            <div class="form-row video_images_container">
                <ul class="video_images"></ul><input id="video_image_gallery">
                <p class="add_video_images"><a></a></p>
            </div>
        </form>`, { runScripts: 'outside-only' });
        const { window } = dom;
        t.after(() => window.close());
        const $ = jquery(window);
        window.masvideos_edit_video_params = { media_unavailable: 'Uploader unavailable' };
        return { $, window };
    }

    test(file + ' reports missing media for every picker and allows retry', t => {
        const { $, window } = setup(t);
        window.eval(script);
        for (const selector of ['.masvideos_upload_video_button', '.masvideos_upload_image_button', '.add_video_images a']) {
            $(selector).trigger('click').trigger('click');
            const error = $(selector).closest('.form-row').find('[role="alert"]');
            assert.equal(error.length, 1);
            assert.equal(error.text(), 'Uploader unavailable');
        }
        window.wp = { media: () => ({ on() {}, open() {} }) };
        $('.masvideos_upload_video_button').trigger('click');
        assert.equal($('.show_if_video_file [role="alert"]').length, 0);
    });

    test(file + ' synchronizes previews, method visibility and gallery order', t => {
        const { $, window } = setup(t);
        let reorder;
        $.fn.sortable = options => { reorder = options.update; };
        let selected;
        window.wp = { media: () => {
            let select;
            return {
                on(event, callback) { select = callback; },
                open() { select(); },
                state() {
                    const items = selected.map(id => ({ toJSON: () => ({ id, url: 'file-' + id }) }));
                    items.first = () => items[0];
                    return { get: () => items };
                }
            };
        } };
        window.eval(script);
        for (const id of [31, 32]) {
            selected = [id];
            $('.masvideos_upload_video_button').trigger('click');
            assert.equal($('.upload_video_id').val(), String(id));
            assert.equal($('.wp-video video').length, 1);
            assert.equal($('.wp-video source').attr('src'), 'file-' + id);
        }
        for (const method of ['video_url', 'video_embed', 'video_file']) {
            $('#video_choice').val(method).trigger('change');
            assert.notEqual($('.form-row-image_id').css('display'), 'none');
            assert.notEqual($('.show_if_' + method).css('display'), 'none');
            assert.equal($('.show_if_video_file').css('display') === 'none', method !== 'video_file');
        }
        $('.masvideos_remove_video_button').trigger('click');
        assert.equal($('.upload_video_id').val(), '');
        assert.equal($('.wp-video').length, 0);
        selected = [21];
        $('.masvideos_upload_image_button').trigger('click');
        assert.equal($('.upload_image_id').val(), '21');
        assert.equal($('.upload_image_preview').attr('src'), 'file-21');
        $('.masvideos_remove_image_button').trigger('click');
        assert.equal($('.upload_image_id').val(), '');
        assert.equal($('.upload_image_preview').attr('src'), 'placeholder.jpg');
        selected = [11, 12];
        $('.add_video_images a').trigger('click');
        assert.equal($('#video_image_gallery').val(), '11,12');
        $('.video_images li.image').last().prependTo('.video_images');
        reorder();
        assert.deepEqual($('#video_image_gallery').val().split(',').filter(Boolean), ['12', '11']);
        $('.video_images a.delete').first().trigger('click');
        assert.deepEqual($('#video_image_gallery').val().split(',').filter(Boolean), ['11']);
    });
}

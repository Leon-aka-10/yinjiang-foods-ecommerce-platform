<?php

it('switches to Simplified Chinese and persists it in the session', function () {
    $this->post('/locale/zh_CN')->assertRedirect();

    expect(session('locale'))->toBe('zh_CN');
});

it('rejects unsupported locales', function () {
    $this->post('/locale/fr')->assertNotFound();
});

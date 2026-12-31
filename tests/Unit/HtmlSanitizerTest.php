<?php

declare(strict_types=1);

use App\Support\HtmlSanitizer;

it('preserves safe rich-text HTML markup and Bengali Unicode characters', function (): void {
    $input = '<h2>ঢাকাই জামদানি</h2><p>Handwoven <strong>cotton</strong> with <a href="https://mamabari.co.uk/shop" target="_blank">link</a>.</p><table><tr><th>Size</th><td>M</td></tr></table>';
    $clean = HtmlSanitizer::clean($input);

    expect($clean)
        ->toContain('<h2>ঢাকাই জামদানি</h2>')
        ->toContain('<strong>cotton</strong>')
        ->toContain('rel="noopener noreferrer"')
        ->toContain('<table>');
});

it('strips script tags, iframes, inline event handlers, and javascript URLs', function (): void {
    $input = '<p onclick="alert(1)">Hello</p><script>alert("xss")</script><iframe src="https://evil.test"></iframe><a href="javascript:alert(2)">Bad</a><img src="/images/ok.webp" onerror="steal()" alt="Safe">';
    $clean = HtmlSanitizer::clean($input);

    expect($clean)
        ->toContain('<p>Hello</p>')
        ->toContain('<img src="/images/ok.webp" alt="Safe">')
        ->not->toContain('<script')
        ->not->toContain('<iframe')
        ->not->toContain('onclick')
        ->not->toContain('onerror')
        ->not->toContain('javascript:');
});

it('returns null for null input and empty string for blank input', function (): void {
    expect(HtmlSanitizer::clean(null))->toBeNull();
    expect(HtmlSanitizer::clean('   '))->toBe('');
});

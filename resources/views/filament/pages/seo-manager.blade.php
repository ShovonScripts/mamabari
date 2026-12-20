<x-filament-panels::page>
    <div class="mb-seo">
        {{-- Tabs --}}
        <div class="mb-seo-tabs" role="tablist" aria-label="SEO Manager sections">
            <button
                type="button"
                role="tab"
                aria-selected="{{ $activeTab === 'overview' ? 'true' : 'false' }}"
                wire:click="setTab('overview')"
                class="mb-seo-tab {{ $activeTab === 'overview' ? 'is-active' : '' }}"
            >
                Overview &amp; Audit
            </button>
            <button
                type="button"
                role="tab"
                aria-selected="{{ $activeTab === 'global' ? 'true' : 'false' }}"
                wire:click="setTab('global')"
                class="mb-seo-tab {{ $activeTab === 'global' ? 'is-active' : '' }}"
            >
                Global Meta &amp; Verification
            </button>
            <button
                type="button"
                role="tab"
                aria-selected="{{ $activeTab === 'robots' ? 'true' : 'false' }}"
                wire:click="setTab('robots')"
                class="mb-seo-tab {{ $activeTab === 'robots' ? 'is-active' : '' }}"
            >
                Sitemap &amp; Robots.txt
            </button>
        </div>

        {{-- TAB 1: OVERVIEW & AUDIT --}}
        @if ($activeTab === 'overview')
            @php
                $score = (int) $audit['score'];
                $scoreClass = $score >= 80 ? 'is-good' : ($score >= 50 ? 'is-warn' : 'is-bad');
            @endphp

            @if (! empty($audit['global_alerts']))
                <div class="mb-seo-alerts">
                    @foreach ($audit['global_alerts'] as $alert)
                        <div class="mb-seo-alert">{{ $alert }}</div>
                    @endforeach
                </div>
            @endif

            <div class="mb-seo-kpi-grid">
                <div class="mb-seo-card mb-seo-score-card">
                    <div class="mb-seo-score-ring {{ $scoreClass }}">
                        <span class="mb-seo-score-num">{{ $score }}</span>
                        <span class="mb-seo-score-sub">/100</span>
                    </div>
                    <div>
                        <div class="mb-seo-card-kicker">SEO Health Score</div>
                        <div class="mb-seo-card-desc">
                            {{ $audit['total_entities'] - $audit['entities_with_issues'] }} of {{ $audit['total_entities'] }} published items optimised
                        </div>
                    </div>
                </div>

                <div class="mb-seo-card">
                    <div class="mb-seo-card-kicker">Indexed Sitemap URLs</div>
                    <div class="mb-seo-kpi-val">{{ $audit['sitemap_urls_count'] }}</div>
                    <div class="mb-seo-card-desc">Updated: {{ $audit['sitemap_generated_at'] }}</div>
                    <a href="/sitemap.xml" target="_blank" rel="noopener noreferrer" class="mb-seo-link">View /sitemap.xml ↗</a>
                </div>

                <div class="mb-seo-card">
                    <div class="mb-seo-card-kicker">Active Redirects</div>
                    <div class="mb-seo-kpi-val">{{ $audit['active_redirects'] }}</div>
                    <div class="mb-seo-card-desc">{{ number_format($audit['total_redirect_hits']) }} total hits recorded</div>
                    <a href="/admin/seo-redirects" wire:navigate class="mb-seo-link">Manage 301/302 rules →</a>
                </div>

                <div class="mb-seo-card">
                    <div class="mb-seo-card-kicker">Items Needing Attention</div>
                    <div class="mb-seo-kpi-val {{ $audit['entities_with_issues'] > 0 ? 'mb-text-warn' : 'mb-text-good' }}">
                        {{ $audit['entities_with_issues'] }}
                    </div>
                    <div class="mb-seo-card-desc">
                        {{ count($audit['product_issues']) }} products · {{ count($audit['category_issues']) }} categories · {{ count($audit['page_issues']) }} pages
                    </div>
                    <a href="/robots.txt" target="_blank" rel="noopener noreferrer" class="mb-seo-link">View /robots.txt ↗</a>
                </div>
            </div>

            {{-- Live Google SERP Preview --}}
            <div class="mb-seo-card mb-seo-serp-card">
                <div class="mb-seo-section-head">
                    <h3>Google Search Preview (Homepage)</h3>
                    <span class="mb-seo-muted">Live preview based on your Global Meta settings</span>
                </div>
                <div class="mb-seo-serp">
                    <div class="mb-seo-serp-url">{{ $siteUrl }}</div>
                    <div class="mb-seo-serp-title">{{ $seo_site_title ?: 'Mamabari' }}</div>
                    <div class="mb-seo-serp-desc">
                        {{ $seo_default_description ?: 'Add a default meta description in Global Meta & Verification to improve click-through rates.' }}
                    </div>
                </div>
            </div>

            {{-- Audit Issues Table --}}
            <div class="mb-seo-card">
                <div class="mb-seo-section-head">
                    <h3>SEO Audit Issues</h3>
                    <span class="mb-seo-muted">Click Edit to add missing titles or descriptions</span>
                </div>

                @if ($audit['entities_with_issues'] === 0)
                    <div class="mb-seo-empty">
                        All published products, categories, and pages pass your SEO meta checks.
                    </div>
                @else
                    <div class="mb-seo-table-wrap">
                        <table class="mb-seo-table">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Name &amp; URL</th>
                                    <th>Issues Detected</th>
                                    <th class="mb-align-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach (array_slice($audit['product_issues'], 0, 12) as $item)
                                    <tr>
                                        <td><span class="mb-seo-type mb-type-product">Product</span></td>
                                        <td>
                                            <div class="mb-seo-item-name">{{ $item['label'] }}</div>
                                            <div class="mb-seo-item-slug">{{ $item['slug'] }}</div>
                                        </td>
                                        <td>
                                            <div class="mb-seo-pill-row">
                                                @foreach ($item['problems'] as $p)
                                                    <span class="mb-seo-issue-pill">{{ $p }}</span>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td class="mb-align-right">
                                            <a href="{{ $item['edit_url'] }}" wire:navigate class="mb-seo-edit-btn">Edit →</a>
                                        </td>
                                    </tr>
                                @endforeach

                                @foreach ($audit['category_issues'] as $item)
                                    <tr>
                                        <td><span class="mb-seo-type mb-type-category">Category</span></td>
                                        <td>
                                            <div class="mb-seo-item-name">{{ $item['label'] }}</div>
                                            <div class="mb-seo-item-slug">{{ $item['slug'] }}</div>
                                        </td>
                                        <td>
                                            <div class="mb-seo-pill-row">
                                                @foreach ($item['problems'] as $p)
                                                    <span class="mb-seo-issue-pill">{{ $p }}</span>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td class="mb-align-right">
                                            <a href="{{ $item['edit_url'] }}" wire:navigate class="mb-seo-edit-btn">Edit →</a>
                                        </td>
                                    </tr>
                                @endforeach

                                @foreach ($audit['page_issues'] as $item)
                                    <tr>
                                        <td><span class="mb-seo-type mb-type-page">Page</span></td>
                                        <td>
                                            <div class="mb-seo-item-name">{{ $item['label'] }}</div>
                                            <div class="mb-seo-item-slug">{{ $item['slug'] }}</div>
                                        </td>
                                        <td>
                                            <div class="mb-seo-pill-row">
                                                @foreach ($item['problems'] as $p)
                                                    <span class="mb-seo-issue-pill">{{ $p }}</span>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td class="mb-align-right">
                                            <a href="{{ $item['edit_url'] }}" wire:navigate class="mb-seo-edit-btn">Edit →</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif

        {{-- TAB 2: GLOBAL META & VERIFICATION --}}
        @if ($activeTab === 'global')
            <form wire:submit="saveGlobalSettings" class="mb-seo-card mb-seo-form">
                <div class="mb-seo-section-head">
                    <h3>Global Meta Tags, Open Graph &amp; Verification</h3>
                    <span class="mb-seo-muted">Applied automatically across the storefront via <code>app.blade.php</code></span>
                </div>

                <div class="mb-seo-grid-2">
                    <div class="mb-seo-field">
                        <label for="seo_site_title">
                            Default Site Title
                            <span class="mb-seo-counter">{{ mb_strlen($seo_site_title) }}/60</span>
                        </label>
                        <input id="seo_site_title" type="text" wire:model.live="seo_site_title" class="mb-seo-input" />
                        @error('seo_site_title') <div class="mb-seo-err">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-seo-field">
                        <label for="seo_title_suffix">Title Suffix</label>
                        <input id="seo_title_suffix" type="text" wire:model="seo_title_suffix" placeholder="| Mamabari" class="mb-seo-input" />
                        @error('seo_title_suffix') <div class="mb-seo-err">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="mb-seo-field">
                    <label for="seo_default_description">
                        Default Meta Description
                        <span class="mb-seo-counter">{{ mb_strlen($seo_default_description) }}/160</span>
                    </label>
                    <textarea id="seo_default_description" rows="3" wire:model.live="seo_default_description" class="mb-seo-input"></textarea>
                    @error('seo_default_description') <div class="mb-seo-err">{{ $message }}</div> @enderror
                </div>

                <div class="mb-seo-grid-2">
                    <div class="mb-seo-field">
                        <label for="seo_default_og_image">Default Social / OG Image URL</label>
                        <input id="seo_default_og_image" type="text" wire:model="seo_default_og_image" placeholder="/images/hero-nakshi-bg.jpg" class="mb-seo-input" />
                    </div>

                    <div class="mb-seo-field">
                        <label for="seo_twitter_handle">Twitter / X Handle</label>
                        <input id="seo_twitter_handle" type="text" wire:model="seo_twitter_handle" placeholder="@mamabariuk" class="mb-seo-input" />
                    </div>

                    <div class="mb-seo-field">
                        <label for="seo_organization_name">Organisation Name (JSON-LD)</label>
                        <input id="seo_organization_name" type="text" wire:model="seo_organization_name" class="mb-seo-input" />
                        @error('seo_organization_name') <div class="mb-seo-err">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-seo-field">
                        <label for="seo_organization_logo">Organisation Logo URL (JSON-LD)</label>
                        <input id="seo_organization_logo" type="text" wire:model="seo_organization_logo" placeholder="/images/hero-nakshi-bg.jpg" class="mb-seo-input" />
                    </div>

                    <div class="mb-seo-field">
                        <label for="seo_google_verification">Google Search Console Verification Code</label>
                        <input id="seo_google_verification" type="text" wire:model="seo_google_verification" placeholder="Paste content value only" class="mb-seo-input" />
                    </div>

                    <div class="mb-seo-field">
                        <label for="seo_bing_verification">Bing Webmaster Verification Code</label>
                        <input id="seo_bing_verification" type="text" wire:model="seo_bing_verification" placeholder="Paste content value only" class="mb-seo-input" />
                    </div>
                </div>

                <label class="mb-seo-toggle-row">
                    <input type="checkbox" wire:model="seo_noindex_site" />
                    <span>
                        <strong>Discourage search engines (noindex / nofollow)</strong>
                        <small>Enable this on staging or local test environments. Keep OFF for live UK launch.</small>
                    </span>
                </label>

                <div class="mb-seo-serp" style="margin-top: 1rem;">
                    <div class="mb-seo-serp-url">{{ $siteUrl }}</div>
                    <div class="mb-seo-serp-title">{{ $seo_site_title ?: 'Mamabari' }}</div>
                    <div class="mb-seo-serp-desc">{{ $seo_default_description ?: 'No default meta description set yet.' }}</div>
                </div>

                <div class="mb-seo-actions">
                    <button type="submit" class="mb-seo-save-btn">Save Global SEO Settings</button>
                </div>
            </form>
        @endif

        {{-- TAB 3: SITEMAP & ROBOTS.TXT --}}
        @if ($activeTab === 'robots')
            <form wire:submit="saveRobotsAndSitemap" class="mb-seo-card mb-seo-form">
                <div class="mb-seo-section-head">
                    <h3>XML Sitemap Inclusion Rules</h3>
                    <a href="/sitemap.xml" target="_blank" rel="noopener noreferrer" class="mb-seo-link">Open /sitemap.xml ↗</a>
                </div>

                <div class="mb-seo-checks">
                    <label class="mb-seo-toggle-row">
                        <input type="checkbox" wire:model="seo_sitemap_include_products" />
                        <span>
                            <strong>Include Active Products</strong>
                            <small>{{ $audit['products_count'] }} active products</small>
                        </span>
                    </label>
                    <label class="mb-seo-toggle-row">
                        <input type="checkbox" wire:model="seo_sitemap_include_categories" />
                        <span>
                            <strong>Include Active Categories</strong>
                            <small>{{ $audit['categories_count'] }} active categories</small>
                        </span>
                    </label>
                    <label class="mb-seo-toggle-row">
                        <input type="checkbox" wire:model="seo_sitemap_include_pages" />
                        <span>
                            <strong>Include Published CMS Pages</strong>
                            <small>{{ $audit['pages_count'] }} published pages</small>
                        </span>
                    </label>
                </div>

                <div class="mb-seo-section-head" style="margin-top: 1.5rem;">
                    <h3>robots.txt Editor</h3>
                    <button type="button" wire:click="resetRobotsTxt" class="mb-seo-edit-btn">Reset to Default</button>
                </div>

                <div class="mb-seo-field">
                    <textarea rows="8" wire:model="seo_robots_txt" class="mb-seo-input mb-seo-mono"></textarea>
                    <small class="mb-seo-muted">Served directly at <a href="/robots.txt" target="_blank" rel="noopener noreferrer" class="mb-seo-link">/robots.txt ↗</a>. If staging noindex mode is enabled, robots.txt automatically outputs <code>Disallow: /</code>.</small>
                </div>

                <div class="mb-seo-actions">
                    <button type="submit" class="mb-seo-save-btn">Save &amp; Regenerate Sitemap</button>
                </div>
            </form>
        @endif
    </div>
</x-filament-panels::page>

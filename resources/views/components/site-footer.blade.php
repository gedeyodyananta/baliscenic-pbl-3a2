@props(['compact' => false])

<footer class="bs-footer {{ $compact ? 'bs-footer--compact' : 'bs-footer--editorial' }}">
    @if($compact)
        <div class="container-page bs-footer__compact-inner">
            <p class="bs-footer__compact-copyright">
                &copy; {{ date('Y') }} BALI SCENIC. {{ __('app.footer_rights') }}
            </p>
            <nav class="bs-footer__legal bs-footer__legal--compact" aria-label="{{ __('app.footer_terms') }}, {{ __('app.footer_privacy') }}">
                <a href="{{ route('terms') }}">{{ __('app.footer_terms') }}</a>
                <a href="{{ route('privacy') }}">{{ __('app.footer_privacy') }}</a>
            </nav>
        </div>
    @else
        <div class="container-page bs-footer__container">
            <div class="bs-footer__grid">
                <div class="bs-footer__brand">
                    <picture class="bs-footer__wordmark-picture">
                        <source media="(min-width: 1101px)" srcset="{{ asset('assets/branding/baliscenic-dark-footer-desktop.svg') }}">
                        <x-brand-logo variant="dark" class="bs-footer__wordmark" width="144" height="68" />
                    </picture>
                    <p class="bs-footer__brand-statement">{{ __('app.footer_brand_statement') }}</p>
                </div>

                <nav class="bs-footer__group" aria-labelledby="bs-footer-explore-heading">
                    <h2 id="bs-footer-explore-heading">{{ __('app.footer_explore_title') }}</h2>
                    <ul>
                        <li><a href="{{ route('home') }}">{{ __('app.nav_home') }}</a></li>
                        <li><a href="{{ route('destinations.index') }}">{{ __('app.nav_destinations') }}</a></li>
                        <li><a href="{{ route('about') }}">{{ __('app.nav_about') }}</a></li>
                    </ul>
                </nav>

                <nav class="bs-footer__group" aria-labelledby="bs-footer-discover-heading">
                    <h2 id="bs-footer-discover-heading">{{ __('app.footer_discover_title') }}</h2>
                    <ul>
                        <li><a href="{{ route('information.index') }}">{{ __('app.nav_information') }}</a></li>
                        <li><a href="{{ route('information.index') }}#journal-stories">{{ __('app.footer_travel_articles') }}</a></li>
                        <li><a href="{{ route('information.index') }}#visitor-guidance-title">{{ __('app.footer_travel_guides') }}</a></li>
                        <li><a href="{{ route('information.index') }}#journal-faq-title">{{ __('app.footer_faqs') }}</a></li>
                    </ul>
                </nav>

                <nav class="bs-footer__group" aria-labelledby="bs-footer-contact-heading">
                    <h2 id="bs-footer-contact-heading">{{ __('app.footer_get_in_touch') }}</h2>
                    <ul>
                        <li><a href="{{ route('contact') }}">{{ __('app.footer_contact') }}</a></li>
                        <li>
                            <a href="https://wa.me/62881081111791" target="_blank" rel="noopener noreferrer">
                                {{ __('app.footer_whatsapp_support') }}
                            </a>
                        </li>
                        <li><a href="mailto:baliscenic1@gmail.com">{{ __('app.footer_email_support') }}</a></li>
                    </ul>
                </nav>
            </div>

            <div class="bs-footer__bottom">
                <p class="bs-footer__copyright">
                    &copy; {{ date('Y') }} BALI SCENIC. {{ __('app.footer_rights') }}
                </p>
                <nav class="bs-footer__legal" aria-label="{{ __('app.footer_terms') }}, {{ __('app.footer_privacy') }}">
                    <a href="{{ route('terms') }}">{{ __('app.footer_terms') }}</a>
                    <a href="{{ route('privacy') }}">{{ __('app.footer_privacy') }}</a>
                </nav>
                <div class="bs-footer__language">
                    <span class="bs-footer__language-label" id="bs-footer-language-label">{{ __('app.footer_language') }}</span>
                    <div class="bs-footer__language-options" role="group" aria-labelledby="bs-footer-language-label">
                        <form method="POST" action="{{ route('lang.switch', 'en') }}">
                            @csrf
                            <button
                                class="bs-footer__language-button"
                                type="submit"
                                lang="en"
                                aria-label="EN (English)"
                                aria-pressed="{{ app()->getLocale() === 'en' ? 'true' : 'false' }}"
                            >EN</button>
                        </form>
                        <form method="POST" action="{{ route('lang.switch', 'id') }}">
                            @csrf
                            <button
                                class="bs-footer__language-button"
                                type="submit"
                                lang="id"
                                aria-label="ID (Indonesian)"
                                aria-pressed="{{ app()->getLocale() === 'id' ? 'true' : 'false' }}"
                            >ID</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif
</footer>

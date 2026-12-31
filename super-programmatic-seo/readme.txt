=== Super Programmatic SEO ===
Contributors: manuelsalazar77
Donate link: https://superprogrammaticseo.ai/pricing
Tags: programmatic seo, ai writer, seo automation, bulk content, content generation
Requires at least: 5.0
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 1.0.56
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

AI-powered content generation for SEO campaigns. Generate 20 free articles/month. Upgrade to PRO for 300 articles/month and advanced features.

== Description ==

Super Programmatic SEO is a WordPress plugin that uses artificial intelligence to generate high-quality, SEO-optimized articles. The FREE version uses Groq AI for fast, free content generation. The PRO version offers multiple AI providers (ChatGPT, Claude, Gemini, and more) plus professional images from Pexels API, making it perfect for content marketers, SEO agencies, and website owners looking to streamline their content creation process.

### FREE Version Features

* **Easy Article Generator**: Simple one-click article generation with just a topic/keyword
* **20 Articles Per Month**: Generous free tier for testing and small projects
* **Groq AI Integration**: Uses Groq's free, ultra-fast AI for high-quality content generation
* **English Language**: Articles generated in English
* **Company Branding**: Incorporates your company details into generated articles
* **SEO Optimization**: Built-in SEO best practices and optimization
* **Configuration Status**: Built-in verification system to ensure all required APIs are configured
* **WordPress Integration**: Seamlessly integrates with WordPress posts and categories
* **No Images in FREE**: Focus on text content (images available in PRO version)

### PRO Version Features (Upgrade Available)

* **300 Articles Per Month**: Up to 10 articles per day (following Google's indexing best practices)
* **Multiple AI Providers**: ChatGPT, Claude, Gemini, DeepSeek, Grok, Groq, and more
* **Professional Images**: Automatic image integration from Pexels API
* **11 Writing Styles**: Formal, professional, conversational, ironic, extra funny, and more
* **7 Languages**: English, Spanish, Italian, French, Portuguese, German, and Romanian
* **Advanced Article Generator**: Customizable content blocks and structure
* **EEAT Optimization**: Enhanced E-A-T (Expertise, Authoritativeness, Trustworthiness) sections
* **FAQ Generation**: Automatic FAQ sections for better SEO
* **Campaign Management**: Organize and manage content campaigns
* **Priority Support**: Direct access to our support team

### External APIs Required

**FREE Version:**
* **Groq API**: For AI content generation (completely free, no credit card required)

**PRO Version:**
* **AI Provider API**: Choose from ChatGPT, Claude, Gemini, DeepSeek, Grok, Groq, and more
* **Pexels API**: For high-quality stock images (optional)

### Security Features

* Nonce verification for all AJAX requests
* User capability checks
* Input sanitization and validation
* Secure API key storage
* Proper WordPress coding standards compliance

### Perfect For

* SEO agencies managing multiple clients
* Content marketers looking to scale content production
* Blog owners wanting consistent, high-quality content
* Businesses needing localized content in multiple languages
* Anyone wanting to leverage AI for content creation

== External Services ==

This plugin relies on external services that are not bundled with WordPress. This section describes what is sent, to whom and when, in line with the WordPress.org guidelines on third-party services.

= Super Programmatic SEO API (https://api.superprogrammaticseo.com) =

Our own hosted API powers the free plan. It is contacted only after you choose to use it, when you:

* register an email address (a one-time verification code is sent to that address),
* verify that code to obtain your site session token,
* read or consume your free monthly quota (20 articles per month by default),
* request server-side article generation.

Data sent: the email address you enter, the name you enter, your site URL and the plugin version. Nothing is sent before you start the registration flow.

Terms and Conditions: https://superprogrammaticseo.com/terms-and-conditions/
Privacy Policy: https://superprogrammaticseo.com/privacy-policy/

= Email delivery providers used by our API =

The verification email is delivered by our API through:

* **Brevo** (https://www.brevo.com/) - transactional delivery of the verification code.
* **Sender.net** (https://www.sender.net/) - fallback transactional delivery of the verification code, and the marketing mailing list. The mailing list is used only when you explicitly opt in to marketing emails; the opt-in checkbox is unchecked by default and is never required to register or to use the free plan.

Data sent: the recipient email address and the verification code.

= DeepSeek (https://www.deepseek.com/) =

Used by our API for server-side AI article generation on the free plan. Data sent: the article title, your company name and the company details you configured in the plugin.

= Groq (https://groq.com/) =

Used only when you choose the "bring your own key" (BYOK) mode and save your own Groq API key under API Settings. Article generation requests are then sent directly from your WordPress site to Groq using your key, and no request is made to our API. If no Groq API key is configured, Groq is never contacted.

= Consent =

Marketing emails are strictly opt-in. The consent checkbox on the registration card is unchecked by default, and leaving it unchecked has no effect on registration, on the free plan or on article generation.

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/super-programmatic-seo` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Navigate to 'Super Programmatic SEO' in your WordPress admin menu
4. **For FREE Version Setup:**
   * Get your free Groq API key from https://console.groq.com/keys (no credit card required!)
   * Add your company details (Company Name and Products/Services are required)
   * Go to 'Easy Article' and start generating your first SEO-optimized article!
5. **For PRO Version Setup:**
   * Configure your preferred AI provider (ChatGPT, Claude, Gemini, etc.)
   * Optionally add Pexels API key for automatic image integration
   * Access advanced features like multiple writing styles and languages

**FREE Version**: Generate up to 20 articles per month with Groq AI (completely free)
**PRO Version**: Generate up to 300 articles per month (10 per day) with multiple AI providers and advanced features

== Frequently Asked Questions ==

= Do I need API keys to use this plugin? =

**FREE Version**: Yes, you need a Groq API key (completely free, no credit card required). Get it at https://console.groq.com/keys

**PRO Version**: Yes, you need an API key from your chosen AI provider (ChatGPT, Claude, Gemini, DeepSeek, Grok, or Groq). Optionally, add a Pexels API key for automatic image integration.

= How much do the APIs cost? =

API pricing varies by provider and changes frequently. We recommend visiting each platform for current pricing:

**FREE Version**: Groq API is currently **completely free** with no credit card required for the 20 articles/month limit.

**PRO Version**: Each AI provider (ChatGPT, Claude, Gemini, DeepSeek, Grok, Groq) has different pricing models. Visit their respective platforms for up-to-date pricing. Pexels API is free for basic usage.

= Can I customize the generated content? =

**FREE Version**: Basic customization with company branding (your company name and details are automatically incorporated into articles).

**PRO Version**: Advanced customization including 11 writing styles (formal, professional, conversational, ironic, extra funny, etc.), customizable content blocks, and enhanced company branding integration.

= Is the content SEO-optimized? =

Yes! Both FREE and PRO versions generate SEO-optimized content.

**FREE Version**: Includes proper heading structure (H2, H3), keyword optimization, and basic SEO best practices.

**PRO Version**: Includes everything in FREE plus enhanced E-E-A-T optimization (Experience, Expertise, Authoritativeness, Trustworthiness), automatic FAQ sections, and advanced SEO features.

= What languages are supported? =

**FREE Version**: English only

**PRO Version**: 7 languages - English, Spanish, Italian, French, Portuguese, German, and Romanian

= How many articles can I generate with the FREE version? =

The FREE version allows you to generate up to 20 articles per month. You can upgrade to PRO for 300 articles per month (10 per day).

= What's the difference between FREE and PRO versions? =

FREE version includes Easy Article generator with basic features (20 articles/month). PRO version includes 300 articles/month, 11 writing styles, 7 languages, advanced article generator, and campaign management.

= Can I upgrade to PRO later? =

Yes! You can upgrade to PRO at any time by visiting https://superprogrammaticseo.ai/pricing

= Do I need the SimpleTOC plugin? =

SimpleTOC is optional for the FREE version. It's recommended for better article structure.

== Screenshots ==

1. Dashboard with configuration status widget and PRO upgrade banner
2. Easy Article generator with monthly usage counter
3. API Settings page for OpenAI and Pexels
4. Company Details configuration (simplified for FREE version)
5. Usage limit reached with upgrade prompt
6. Generated article preview with images
7. PRO upgrade banner with feature comparison

== Changelog ==

= 1.0.56 (2026-12-31) =
* New: clearer error handling when the hosted free plan is temporarily unavailable (shows the server message and when you can retry).
* New: explicit alternative to register without waiting by using your own Groq API key (BYOK).
* Fixed: marketing consent is now a standalone opt-in, unchecked by default and never required to register or to use the free plan.
* Updated: Terms and Conditions and Privacy Policy are shown as informative links below the button, separate from the marketing checkbox.
* Added: "External Services" section documenting the hosted API, Brevo, Sender.net, DeepSeek and Groq (BYOK only).

= 1.0.5 (2026-03-15) =
* New: PRO addon connector system for seamless integration
* New: Image API providers framework (Pexels, Pixabay, Unsplash support)
* New: Image settings foundation for PRO features
* Fixed: Version constant synchronization issue
* Improved: FREE/PRO version detection and compatibility
* Updated: Core stability improvements and bug fixes

= 1.0.4 (2026-02-13) =
* Fixed: Contributor username corrected to manuelsalazar77
* Updated: Plugin tags for better WordPress.org discoverability

= 1.0.3 (2026-02-12) =
* New: Spanish (es_ES) translation added
* New: AI content quality improvements - removes AI-speak and clichés
* Improved: Better content processing for PHP 8.3 compatibility
* Updated: Translation files (.pot, .po, .mo) included

= 1.0.2 (2026-02-06) =
* New: PRO addon compatibility - FREE now detects when PRO addon is active
* New: Unified admin menu when PRO is installed
* Updated: Author information to Delfin Azul
* Updated: Support links and credits

= 0.7.1 (2025-10-22) =
* Fixed: Critical bug where Groq API was not integrating correctly into the FREE version.
* Fixed: Dashboard Configuration now works properly with Company Details validation.
* Fixed: Various minor UI and saving issues in API settings and Dashboard.
* Improved: Better configuration warnings and success messages.
* Updated: ALL documentation, PRO limits, and FAQ sections for clarity.

= 0.7 (2025-10-22) =
* Initial FREE release for WordPress.org.
* Features: Easy Article Generator, 20 articles/month, Groq AI integration, simplified Company Details, and security compliance.

= 0.6 (2025-08-13) =
* PRO Features added: Enhanced article generator with multiple AI providers (ChatGPT, Claude, Gemini, etc.), Pexels image integration, 11 writing styles, and multi-language support.

= 0.5 (2025-07-20) =
* Initial private PRO release.

== Upgrade Notice ==

= 1.0.4 =
Fixed contributor username. Updated plugin tags for better discoverability.

= 1.0.3 =
Spanish translation added. Improved AI content quality. Recommended update for all users.

= 1.0.2 =
PRO addon compatibility and author updates. Recommended for all users planning to use PRO addon.

= 0.7.1 =
Minor bug fixes and documentation improvements. Recommended update for all users.

= 0.7 =
Initial release - no upgrade needed for new installations.

== Privacy Policy ==

This plugin processes data locally on your WordPress installation. API keys are stored securely in your WordPress database, and generated content is stored on your own server.

**FREE Version (hosted free plan)**: If you register for the free plan, the email address you enter, the name you enter and your site URL are sent to our API at https://api.superprogrammaticseo.com. See the "External Services" section above for the full list of providers involved.

**FREE Version (BYOK)**: If you use your own Groq API key instead, article generation requests are sent directly to Groq and nothing is sent to our API. We recommend reviewing Groq's privacy policy for their AI service.

**PRO Version**: We recommend reviewing the privacy policies for your chosen AI provider (ChatGPT, Claude, Gemini, etc.) and Pexels for image services.

== Support ==

For support, feature requests, or bug reports:
* Visit: [https://superprogrammaticseo.com/](https://superprogrammaticseo.com/)
* Email: support@superprogrammaticseo.com

== Credits ==

Developed and operated by Defin Azul, S.A.S. de C.V. (trading as Delfin Azul), the company behind the Super Programmatic SEO brand.

Website: [https://superprogrammaticseo.com/](https://superprogrammaticseo.com/)

Terms and Conditions: [https://superprogrammaticseo.com/terms-and-conditions/](https://superprogrammaticseo.com/terms-and-conditions/)

Privacy Policy: [https://superprogrammaticseo.com/privacy-policy/](https://superprogrammaticseo.com/privacy-policy/)

== Upgrade to PRO ==

Unlock the full potential of Super Programmatic SEO:

* **300 Articles Per Month**: Up to 10 articles per day (following Google's indexing best practices)
* **Multiple AI Providers**: Choose from ChatGPT, Claude, Gemini, DeepSeek, Grok, Groq, and more
* **Professional Images**: Automatic image integration from Pexels API
* **11 Writing Styles**: Choose from formal, professional, conversational, ironic, and more
* **7 Languages**: Generate content in English, Spanish, Italian, French, Portuguese, German, and Romanian
* **Advanced Article Generator**: Customizable content blocks and structure
* **E-E-A-T Optimization**: Enhanced Experience, Expertise, Authoritativeness, Trustworthiness sections
* **FAQ Generation**: Automatic FAQ sections for better SEO
* **Campaign Management**: Organize and manage content campaigns
* **Priority Support**: Direct access to our support team

**Upgrade Now**: https://superprogrammaticseo.ai/pricing

== Development ==

Contributing developers can find the plugin source code and contribute at: https://github.com/BDMarketingDev/super-programmatic-seo
# WP Bangla Radar

## Overview

WP Bangla Radar is a premium WordPress plugin that provides trusted financial data for Bangladesh without requiring API keys. The plugin delivers real-time information on gold prices, silver prices, currency exchange rates, remittance rates, and stock market data through a modular architecture with customizable shortcodes.

The core value proposition is simplicity: users can install the plugin, apply styling preferences, and immediately use shortcodes to display Bangladesh financial data on their websites. The plugin scrapes data from trusted local sources including BAJUS (Bangladesh Association of Jewellers Union and Society), Bangladesh Bank, Sonali Exchange, and DSE (Dhaka Stock Exchange).

## User Preferences

Preferred communication style: Simple, everyday language.

## System Architecture

### Plugin Architecture
The plugin follows a modular WordPress architecture where each data source (Gold, Silver, Cross Rates, Remittance, Stock Market) is implemented as a separate module. This allows users to enable/disable specific modules based on their needs while maintaining a clean separation of concerns.

### Data Collection Strategy
The plugin uses web scraping to collect data from official Bangladesh financial sources rather than relying on external APIs. This eliminates the need for API keys and ensures data authenticity from local sources. Each module has dedicated scrapers for their respective data sources.

### Caching Architecture
To ensure optimal performance and avoid overloading source websites, the plugin implements a comprehensive caching strategy using WordPress transients and database storage. All data is cached locally and served from cache on frontend rendering, with configurable refresh intervals (default 10 minutes for fast-moving data).

### Frontend Components
The plugin provides shortcode-based frontend components with built-in styling options. Each module exposes specific shortcodes ([wpbr_gold], [wpbr_silver], [wpbr_rate], [wpbr_remit], [wpbr_stock]) that can be customized with parameters for display preferences.

### Chart Integration
Historical data visualization is implemented using Chart.js with support for technical indicators. Charts are optional per shortcode and include interactive features like time range selection and fullscreen viewing.

### Internationalization
The plugin supports bilingual operation (English/Bangla) with admin-configurable default language settings. All user-facing strings are prepared for translation using WordPress i18n standards.

### Admin Interface
A comprehensive admin panel provides module management, styling options, language settings, and source attribution controls. The interface uses AJAX for real-time module testing and configuration updates without page reloads.

## External Dependencies

### Data Sources
- **BAJUS**: Gold and silver price data from Bangladesh Association of Jewellers Union and Society
- **Bangladesh Bank**: Official exchange rates for cross-currency conversions to BDT
- **Sonali Exchange**: Remittance rates for international money transfers
- **DSE (Dhaka Stock Exchange)**: Stock market indices and top gainers/losers data

### Frontend Libraries
- **Chart.js**: Interactive charting library for historical data visualization and technical indicators
- **jQuery**: JavaScript framework for admin interface interactions and AJAX functionality

### WordPress Dependencies
- **WordPress Core**: Minimum version 5.8+ with support for modern WordPress features
- **PHP**: Version 7.4+ (recommended 8.0+) for optimal performance and security
- **WordPress Transients API**: For data caching and performance optimization
- **WordPress i18n**: For multilingual support and localization

### Development Tools
The plugin follows WordPress coding standards and implements security best practices including input sanitization, capability checks, and nonce verification for all admin actions.
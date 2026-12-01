
# VELORA Core Plugin Architecture

## 1. Architecture Style

VELORA follows a Modular Monolithic Architecture built on WordPress and PHP.

The platform uses a central custom plugin to organize business functionality into independent modules while sharing common infrastructure and services.

## 2. Core Components

### Core
Responsible for:
- Plugin initialization.
- Module registration.
- Application lifecycle.
- Shared configuration.
- Component coordination.

### Modules
Responsible for independent business functionality:

- Corporate: Corporate website functionality.
- Store: WooCommerce extensions and shopping functionality.
- Customer: Customer account functionality.
- Admin: Enterprise administration functionality.

### Shared
Responsible for reusable technical capabilities:

- Shared contracts and interfaces.
- Common helpers.
- Exception handling.
- Reusable support components.

### Theme
Responsible for:
- Website presentation.
- Templates and layouts.
- Navigation and visual components.
- Responsive user interfaces.

## 3. Architectural Principles

- Separation of Concerns.
- Modular Design.
- Single Responsibility Principle.
- Reusable Components.
- Loose Coupling.
- High Cohesion.
- WordPress Coding Standards.
- WooCommerce API Compatibility.

## 4. Dependency Rules

- Core manages module initialization.
- Modules must not depend on other modules' internal implementations.
- Shared components must remain independent of business modules.
- Business logic must not depend on theme presentation.
- WooCommerce functionality must be extended through supported APIs and hooks.
- WordPress Core files must never be modified.

## 5. Technology Foundation

- WordPress: Content Management System.
- PHP: Backend Development.
- WooCommerce: eCommerce Engine.
- MySQL: Database.
- HTML, CSS, JavaScript: Frontend Development.
- WordPress REST API: API Communication.

## 6. Architecture Goal

Establish a modular, maintainable, extensible, and production-oriented foundation that supports the development of the Corporate Website, Online Store, Customer Portal, and Admin Dashboard.

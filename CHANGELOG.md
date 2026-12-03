# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-02

### Added
- The **Sign-in methods** tab on the customer page in the admin: each sign-in method of the customer with its method, its name, when it was added and when it was last used.
- **Remove** for one sign-in method and **Remove all** for every one of them, each after a confirmation, for a role with the permission **Manage customer sign-in methods**. When change notifications are on, the customer gets an email about each removed method, saying a store administrator removed it. Recovery codes have no Remove of their own: they go with the customer's last second-step method.

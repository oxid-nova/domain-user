# Changelog

All changes of `oxid-nova/domain-user` that ship. Versions follow semantic versioning. The first version is
0.2.0: all domain packages of a runtime have one version.

## 0.2.0 — unreleased

- The module `UserModule` with the module interfaces `Users` (users and addresses), `Groups` and
  `AccessRightGroups`.
- Tables `user_users`, `user_addresses`, `user_groups`, `user_group_members`, `user_access_right_groups`,
  `user_access_rights`, `user_access_right_group_members` for MySQL and PostgreSQL.
- Registration with a unique e-mail address and an Argon2id hash of the password; it records the event
  `customer.created@1`.
- The operation `getCustomer` of the public API version 1, as an adapter for `oxid-nova/kernel-contracts` 0.3.

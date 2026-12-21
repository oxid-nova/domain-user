# oxid-nova/domain-user

Domain module user: users, addresses, groups and access right groups, and the customer operation of the public API.

Tier 2 of the platform. The kernel loads the module from the runtime `composer.json`
(`extra.oxid-nova.module` names `UserModule`), runs its migrations and calls its API adapter. The package
requires `oxid-nova/kernel-contracts` only. The package and its tables say "user"; the public contract says
"customer" (operation `getCustomer`, event `customer.created@1`).

| Part | Content |
| ---- | ------- |
| `src/Users.php` | The module interface for users and addresses: register, find by ID or e-mail address, change the name, save and remove an address, set a default address. |
| `src/Groups.php` | The groups of users. A user has several groups; one is the main group (`customer_group` of the contract). |
| `src/AccessRightGroups.php` | The access right groups. A group holds names of access rights; a user has the rights of each of its groups. |
| `src/User.php`, `src/Address.php`, … | The objects of the module interfaces. |
| `src/Event` | The payload of the event `customer.created@1`. |
| `src/Api/V1` | The adapter of the operation `getCustomer` of the public API version 1. |
| `src/Storage` | The users in the tables `user_*`. One SQL for MySQL and PostgreSQL. |
| `src/Schema` | The migrations: one table for each migration. |

- The module owns the tables `user_*`. No other package reads them.
- The ID of a user in the module interfaces and in the public contract is a random text of 32 hexadecimal
  characters. The number of the row stays in the module.
- The e-mail address is the business key: stored in small letters, unique. A second registration with it is
  refused with `EmailTaken`; the unique index decides between two registrations at the same time.
- The module keeps no password, only an Argon2id hash with the default cost of PHP. A password has 10
  characters or more. No API response and no event shows the hash.
- A registration writes the user and records `customer.created@1` in one database transaction (a savepoint
  inside the transaction of a request): a refused registration leaves the transaction of the caller in order.
- A user is read with 3 statements (user, addresses, groups); the rights of a user with 1. The tests count them.
- An access right is a name of the form `<area>.<action>`. The module stores and reads the names. No
  operation checks a right yet, and there is no fixed list of rights.
- `Users::register`, `Groups` and `AccessRightGroups` have no caller in the platform yet: the GraphQL API of
  the storefront and the import of customers are later steps. The tables have no foreign keys.
- The interfaces move into the package `oxid-nova/domain-user-contracts` when the first other domain module
  needs them.

## Development

The integration tests need a database: `DATABASE_URL` selects MySQL or PostgreSQL. Run the gate on both. Use
a database that no other test run uses: the tests remove each table.

Docker is the only tool that the host needs.

```sh
./bin/pre-commit-check.sh --full          # all gates; must end with "Status: COMMITABLE" before every commit
./bin/pre-commit-check.sh --gate=unit     # one gate: phpcs, phpstan, phpmd, suppressions, dead-code,
                                          # boundaries, gitleaks, unit, integration
```

The engineering rules are in `docs/_engeneering_requirements.md` of the repository `oxid-nova/docs`.

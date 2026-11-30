# Meros Email Connectors

Microsoft 365 mailbox and Mailchimp integrations for Meros Framework.

## Mailchimp template sending

Transactional template sending is supported through the integration API.
The package does not register a Mailchimp template flow action. See the
[Mailchimp API guide](https://github.com/mirror-and-mountain/meros-docs/blob/main/packages/meros-email-connectors/README.md#mailchimp)
for supported operations.

## Documentation

- [Mailbox setup, shared mailboxes and Mailchimp operations](https://github.com/mirror-and-mountain/meros-docs/blob/main/packages/meros-email-connectors/README.md)
- [Package developer testing](https://github.com/mirror-and-mountain/meros-docs/blob/main/framework/testing/package-developers.md)

Detailed documentation is maintained in [meros-docs](https://github.com/mirror-and-mountain/meros-docs).

## Testing before a pull request or release

Run `composer test` and `composer test:integration` from a source checkout with
development dependencies. From a consuming theme, also run:

```sh
wp meros:test settings --all --provider=meros_email_connectors
wp meros:test integrations --all --provider=meros_email_connectors
```

These checks use isolated WordPress and a dedicated test database. They verify
registration, not live account credentials/connectivity, and do not replace
Microsoft 365 and Mailchimp behavior tests. See the
[testing workflow](https://github.com/mirror-and-mountain/meros-docs/blob/main/framework/testing/README.md)
for setup and CI/release gates.

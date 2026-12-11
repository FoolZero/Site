# f1_hidden

Deze map staat **naast** en één niveau hoger dan de publieke site-map en mag nooit als document-root worden ingesteld.

Bevat:
- `config.php`: database- en SMTP-instellingen;
- `uploads/avatars/`: persoonsgegevens/profielfoto's;
- `logs/`: e-mail- en applicatielogs;
- `sessions/`: PHP-sessiebestanden.

Aanbevolen rechten: map `750`, `config.php` `640`, schrijfmappen `770` voor de PHP-gebruiker.

# Režie 2.37

Spusťte Editor237.cmd ve složce vyroba s Pythonem 3 a Tkinterem. Výchozí scéna má deset sekund. Pro delší pořad otevřete JSON scény 2.30 s požadovanou délkou.

1. Zvolte profil. Ve scénáři upravte úvod dvojklikem. Přidat vloží úsek za výběr. Zdroje oddělte znakem |.
2. V kartě Kamery a stěna vyberte záběr. Přidat rozdělí záběr v absolutním čase od začátku pořadu. Dvojklik změní kameru a grafiku. Odebrat prodlouží předchozí záběr, u prvního prodlouží následující.
3. Zpět vrací jednu změnu včetně otevření jiného projektu. Před zavřením uložte kopii pod novým jménem. Zavření vyžaduje potvrzení.
4. Uložit kopii uchová celý projekt. Export scény zapíše pouze scénu 2.30 pro náhled. Kontrola ověřuje plán, kamery a časování. Dostupnost médií, hlas a zvukové časy vyžadují zvlášť compile_preview z 2.36.

Testy z vyroba spustíte přes `python -m unittest test_editor237 test_production236`.

# Unreleased

**Behoben**

- `Scroll:Area` gibt den Randzustand jetzt über ein einziges Attribut `data-scroll-area` mit leerzeichengetrennten Richtungen (`up`, `down`, `start`, `end`; entfällt, wenn nichts scrollbar ist) statt `data-scroll-*` aus. Dadurch wird Shopwares `ScrollUpPlugin` nicht mehr fälschlich auf Scrollbereichen initialisiert und der Fehler entfällt. Richtungen per `[data-scroll-area~='up']` ansprechen.

# 3.0.0-rc6

- Der Cookie-Hinweis erscheint als schwebende Karte. Beim ersten Einblenden bleibt der Tastaturfokus erhalten.
- Mit `ViewsTheme.config.stickyHeader` bleibt die Standard-Kopfzeile beim Scrollen auf Desktop- und Mobilgeräten sichtbar. Die Einstellung ist standardmäßig deaktiviert.
- Die Gast-Wunschliste prüft die vollständige Antwort, bevor sie fehlende Produkte entfernt. Beim Abbruch der Suche endet der Ladezustand. Schlägt der Import einer Komponente fehl, werden die übrigen weiterhin geladen.
- Änderungen am Warenkorb behalten ihre Reihenfolge. Warenkorbseite und Drawer lassen sich nach Ladefehlern wieder aktualisieren. Fehlgeschlagene Mengenänderungen können erneut gesendet werden.
- Im Variantenraster lassen sich digitale Varianten mit einer Höchstbestellmenge von eins wieder auswählen. Das Raster berücksichtigt Mindestbestellmenge und Mengenstaffelung je Variante.
- Das Variantenraster rendert ausschließlich die vorgesehenen Komponenten für Zeilen und Seitennavigation. Unbekannte Templates und ungültige Warenkorbpositionen führen zu HTTP 400. Siehe [Anfrageformat](docs/features/variants-grid.md#custom-controller).
- Die Paketmetadaten verlangen Shopware `~6.7.16`. Die Release-Archive lassen Tests und Designdateien aus. Lizenzhinweise, Installationsanleitung und Update-Hinweise für Child-Themes wurden aktualisiert.

# 3.0.0

**Hinweise zum Update**

[Anleitung zum Update auf ViewsTheme 3.0](UPGRADE-3.0.md)

- Für die GARAN-Route und `sw_garan_label_link` sind `shopware/core` und `shopware/storefront` in Version `~6.7.16` erforderlich (#200)
- `Order:Reorder` sendet an `frontend.checkout.cart.reorder` statt an `frontend.checkout.line-item.add`. Die Formularaktion als `url` verwenden, den Block `items` und versteckte `lineItems[…]` entfernen und die Nachbestellung ausblenden, wenn kein Produkt dafür infrage kommt (#182)
- Raster und Variante `empty` in `Cart:Page` von `items` nach `main` verschieben. Getrennte Steuerelemente für Menge und Entfernen, Aktionen, verschachtelte Positionen, Downloads und Bestellwährung prüfen (#182)
- Für Bestellkommentare `sessionStorage`, für Zahlungsänderungen `page.selectedPaymentMethodId` und für das Öffnen des Warenkorbs `core.cart.openOffcanvasAfterAddToCart` prüfen. `checkoutAddProductByNumberFormActive` ist standardmäßig deaktiviert (#182)
- In `Product:Listing:Results` für `<twig:block name="empty">` jetzt `{% vi_block empty %}` verwenden. Das Wurzelelement von `Wishlist` nutzt `d-contents` statt `hidden` (#185)
- Auf Gast-Wunschlisten `data-product-information` an den Karten beibehalten. `prune` bei `ViewsTheme:Wishlist:Changed`, `ViewsTheme:Wishlist:Merged` und das Entfernen der letzten Karte über `removeCard` prüfen (#185)
- Die Registrierung sendet `salutationId`, `accountType` und `title` auf oberster Ebene. `Account:Register` deaktiviert `prefixPersonalFields` für persönliche Rechnungsdaten. Präfixe der Lieferadresse beibehalten (#183)
- `Address` nutzt über `Address:Format` das Landesformat. Feldstile durch `format:line:class` oder `:format:cva` ersetzen. Der Block `fullName` entfällt. `salutation`, `firstName` und `lastName` sind neu. Die Adressverwaltung zeigt die Adresse in `label` und lässt `description` leer (#183)
- `ComponentData::field()` akzeptiert als letzten optionalen Parameter `$formViolations`. Fehlerpfade und beide Zweige von `company` prüfen. Nur der Umschalter behält `vi_block` (#183)
- `Pagination::$ownerComponent` kann null sein. Direkt eingebundene `Pagination:Item` nutzen die native Navigation. Für AJAX wie bisher in der Elternkomponente standardmäßig `ViewsTheme:Product:Listing` übergeben (#183)
- Die neue Zeile `newsletter` steht vor Logos und Spalten im Footer. Zum Ausblenden `ViewsTheme.config.footerNewsletterActive` deaktivieren (#184)
- Abgebrochene Übermittlungen setzen keinen Sendestatus mehr und lösen kein `ViewsTheme:Form:Handler:Submit` aus. Versteckte Captcha-Felder werden übersprungen und fehlende reCAPTCHA-Einwilligung verhindert den Versand (#184)
- `Newsletter:Form` folgt `core.loginRegistration.requireDataProtectionCheckbox` mit dem Datenschutztext des Kontaktformulars ohne AGB. Veraltete Aufrufe von `sw_csrf()` und `newsletter.placeholderMail` entfernen (#184)
- Umgebende Elemente in `.form-field-feedback` prüfen. Der Bereich verschwindet jetzt auch bei ausschließlich ausgeblendeten Kindelementen (#184)
- `NewsletterForm` erbt von `AjaxForm`. Überschreibungen von `_show()` und `_shouldReset()` mit `_handleResponse()` abgleichen und `onFormResponse` sowie `removeLoader` beibehalten (#184, #194)
- In `Product:Price` bleibt `listPrice` das umschließende Element. Durchstreichung auf `listPriceValue` verschieben. Ersparnis, barrierefreie Beschriftungen, Vorrang des niedrigsten Preises und Ab-Preise ohne durchgestrichenen Listenpreis prüfen (#186)
- In eigenen Preisermittlungen die optionalen Felder `listPricePercentage`, `regulationPricePercentage` und `displaySalePrice` von `ProductPriceData` füllen (#186)
- `Product:Box` setzt `priceShowTaxNote` für `core.listing.allowBuyInListing` standardmäßig auf `null`. Zum Ausblenden des Hinweises `false` übergeben (#186)
- `productDetailProductNumberActive` deaktivieren, um die neue Produktnummer in der Kaufbox auszublenden (#186)
- Bei Übergabe von `reviewsTabId` das Ziel des neuen Bewertungslinks beibehalten (#186)
- Anpassungen der Lieferinformationen in der Kaufbox von `component/delivery-information.html.twig` nach `Product:DeliveryInformation` verschieben (#186)
- Außerhalb von Produktseiten wechselt `Cms:BuyBox` Varianten über `frontend.cms.buybox.switch`. In eigenen Integrationen `ViewsTheme:Cms:BuyBox:Replace` verarbeiten (#186)
- Das dritte Argument `cms_slot.repository` aus der Vorabversion von `Product:BuyContainer` entfernen. Der boolesche Wert `showHeader` ist standardmäßig `true`. Beim Variantenwechsel übernimmt der `BuyBoxVariantSwitchSubscriber` die CMS-Einstellung über den `BuyBoxHeaderResolver` (#186, #222)
- Für Shopware 6.8 abgekündigte APIs durch Entity-Collections der Suchergebnisse, Produkttypprüfungen beim Versand, `NavigationRoute::ALL_TAG` und `AbstractProductStreamBuilder::enrichCriteria()` ersetzen (#222)
- `viewsTheme.product.unavailable` entfernen. Nur der bedingte Nachlieferungshinweis bleibt (#186)
- Für die bisherige Vollbildansicht `fullScreen` je CMS-Galerie aktivieren. Die Einstellung ist standardmäßig deaktiviert (#186)
- Den neuen Galerieplatzhalter bei fehlenden oder nicht unterstützten Medien prüfen und `fallbackTitle` weiterreichen (#186)
- Importe von `components/icon/icon.html.twig` ersetzen, da das Makro entfällt. Größen und Masken des Themes gelten nur für `span.icon:empty` und `svg.icon`. Bei `span.icon > svg` bleibt die Größe des Kerns erhalten (#188)
- An `Cms:Section` die Medienentität als `backgroundMedia` statt `backgroundImage` übergeben. `img.cms-section-background.media-mode--{mode}` statt Inline-Hintergründen gestalten (#188)
- Anpassungen an `utilities/video.html.twig` für `Gallery:Slide` und `Product:Cover` nach `Media:Video` verschieben und `.vi-media-video` prüfen (#188)
- Anpassungen an Wunschlistenkarten von `component/wishlist/delivery-information.html.twig` nach `Wishlist:DeliveryInformation` verschieben (#188)
- Anpassungen innerer Blöcke der 404- und Wartungsseite nach `Page:NotFound` und `Page:Maintenance` verschieben. Die Einbindung erfolgt in `base_content` und `error_maintenance_body_inner` (#188)
- Fehlende Social-Media-Bilder werden durch `sw-logo-desktop`, dann durch `page-logo` ersetzt. Organization nutzt nur `sw-logo-desktop`. Nach Wegfall der Product-Mikrodaten `JSON_LD_DATA` aktivieren und Cache leeren (#202)
- `Captcha:Legacy` unterstützt nur `honeypot`, `basicCaptcha`, `googleReCaptchaV2` und `googleReCaptchaV3`. Eigene Typen explizit zuordnen und Anpassungen an Core-Templates in Komponenten verschieben (#198)
- CMS-Formularanpassungen nach `Cms:Form`, in den Slot `fields` oder nach `Cms:Form:Contact`, `Cms:Form:Newsletter` und `Cms:Form:RevocationRequest` verschieben. Die Bridge unterstützt nur `contact`, `newsletter` und `revocationRequest`. Eigene Typen separat einbinden (#194)
- 14 weitere CMS-Elemente des Kerns nutzen Theme-Komponenten. Auch bei Cross-Selling, Bildergalerie, Produktbeschreibung und Bewertungen, Produkt-Slider und Sidebar-Filter entfällt `sw_extends`. Innere Anpassungen in Komponenten verschieben. `component/product/listing` und `component/wishlist/listing` behalten die Vererbung (#198)
- Bildanpassung und Seitenverhältnis bei `data-product-display-mode` auf CMS-Produktboxen und Listings in den Modi `contain`, `cover`, `stretch` und `standard` prüfen (#198)
- Anpassungen an `form-violation` und `skip-target` nach `Form:Violation` und `Skip:Target` verschieben (#198)
- Datenschutztext, `requiresTermsOfService`, den Footer-Block `revocation` und Garantiehinweise im Text und im Dialog prüfen (#187)
- Die Tracking-Überschreibung des Themes beibehalten und GA4-Ereignisse nach Einwilligung über `ViewsTheme:Analytics:Event` auswerten. Kaufformulare nutzen die reguläre Formularverarbeitung und `ViewsTheme:Cart:Add` (#231)
- Das GARAN-Label in der Kaufbox und den Dialog für Positionen über `frontend.product.garan-label` beibehalten (#200)
- Fokus im Cookie-Dialog, Fokusrückgabe an den Drawer-Auslöser, Ereigniszuordnung und Sprunglinks prüfen (#201, #205, #207)
- Erzwungenes `d-flex` aus Filterinhalten entfernen und geschlossene Popover bei reduzierter Bewegung prüfen (#211)
- In Child-Themes die entfallenen Props aus den Aufrufen von `Address:Manager:View` (`redirectTo`, `switchUrl`), `LineItem:Header` (`nestingLevel`), `Navigation:Drawer:Item` (`menuUrl`) und `Review:Login` (`parentId`) entfernen (#219)
- `--vi-duration` je nach Komponente durch `--vi-filter-group-duration`, `--vi-filter-chip-duration` oder `--vi-dropdown-duration` ersetzen. `--vi-active-color` in `--vi-navigation-active-color` und `--vi-hover-bg` in `--vi-search-suggest-hover-bg` umbenennen (#220)
- CVA-Anpassungen für `Account:Action` (`label`), `Account:Menu` (`divider`, `dividerLabel`), `Cart:Drawer:Footer` (`summaryFooter`) und `LineItem:Header` (`remove`) entfernen (#220)

**Changelog**
- Beim Öffnen erhält der Dialog den Fokus, beim Schließen wieder der Auslöser. Nach Ladefehlern und abgebrochenen Variantenwechseln werden die Einblendungen entfernt (#221)
- Für 18 Theme-Felder gibt es jetzt deutsche und englische Bezeichnungen und Hilfetexte. Auch der Ladehinweis beim Variantenwechsel und die Beschriftungen der Filter sind übersetzt (#223)
- CMS-Hintergründe, Blockinnenabstände und das Ersatzraster für App-Blöcke verwenden eigene `<style>`-Regeln pro ID. CVA-Wurzelelemente haben jetzt `vi-*`-Klassen. Formularfelder und Videos nutzen Utility-Klassen. Weitere Komponenten berücksichtigen die Einstellung für reduzierte Bewegung (#220)
- Mit `vi_block` lassen sich verschachtelte Slots überschreiben. CVA-Slots steuern die Klassen der Kindelemente, verschachtelte Attribute deren Standardwerte. `Form:Selection` unterstützt jetzt `control:*`. Ungenutzte Attributgruppen wurden angebunden oder entfernt (#219)
- Alle CMS-Elemente des Shopware-Kerns verwenden jetzt Theme-Komponenten, darunter Medien, Videos mit Einwilligung, Kategorienavigation und Produktlisten. Für Plugins und Apps bleibt der Template-Fallback erhalten (#198).
- Die CMS-Formulare für Kontakt, Newsletter und Widerruf nutzen jetzt Theme-Komponenten. Wenn du diese Formulare im Child-Theme angepasst hast, übertrage deine Änderungen auf `Cms:Form` und die zugehörigen Feldkomponenten (#194)
- Die Desktop-Navigation zeigt einen Home-Link, wenn der Verkaufskanal ihn aktiviert, und hebt die aktive Kategorie sowie ihren übergeordneten Pfad in der Leiste und im Flyout hervor (#189)
- Ordner-Kategorien im mobilen Navigations-Drawer verwenden keinen `#`-Link mehr. Ordner mit Kindern öffnen weiterhin ihr Untermenü; Ordner ohne Kinder sind Text (#189)
- Beim Öffnen der Suche auf der Suchseite steht der aktuelle Suchbegriff wieder im Eingabefeld (#189)
- Entfernbare Rabattaktionen (wie Gutscheincodes, einschließlich Versandkosten-Gutscheinen) lassen sich jetzt direkt auf der Warenkorbseite und im Warenkorb-Drawer entfernen (#182)
- Mengenauswahl und Entfernen-Button bei Warenkorb-Positionen werden jetzt unabhängig voneinander ausgewertet, sodass nicht stapelbare Artikel weiterhin entfernt werden können und nicht entfernbare Artikel ihre Mengenauswahl behalten (#182)
- Positionspreise in der Bestellübersicht im Kundenkonto werden jetzt in der Währung der jeweiligen Bestellung statt in der aktiven Verkaufskanal-Währung formatiert (#182)
- Verschachtelte Positionen (wie Bundles oder konfigurierte Produkte) werden jetzt in Warenkorb, Kasse und Bestellübersicht in einem einklappbaren Akkordeon unterhalb der Hauptposition angezeigt (#182)
- Digitale Produkte mit freigegebenen Downloads zeigen jetzt Download-Links in der Bestellübersicht im Kundenkonto an, und digitale Produkte mit einer maximalen Bestellmenge über 1 behalten im Warenkorb eine bearbeitbare Mengenauswahl (#182)
- Produktmerkmale an Positionen in Warenkorb, Kasse und Bestellungen formatieren jetzt Attribute (einschließlich Datum und Maßeinheiten), Eigenschaften, Zusatzfelder und Grundpreise wie im Shopware-Standard (#182)
- Steuerhinweis im Footer des Warenkorb-Drawers behoben: Bei Brutto-Warenkörben wird jetzt der Brutto-Steuerhinweis statt immer des Netto-Hinweises angezeigt (#182)
- Warenkorb-Fehler, -Warnungen und -Hinweise (z. B. Mindestbestellwert oder nicht verfügbare Versand- und Zahlungsarten) werden jetzt im Warenkorb-Drawer und bei AJAX-Aktualisierungen der Warenkorbseite angezeigt (#182)
- Der Warenkorb-Drawer berücksichtigt jetzt die Shopware-Einstellung „Offcanvas-Warenkorb nach dem Hinzufügen eines Produkts öffnen“ (`core.cart.openOffcanvasAfterAddToCart`); ist sie deaktiviert, aktualisiert das Hinzufügen eines Produkts nur den Warenkorb-Zähler, ohne den Drawer zu öffnen (#182)
- Der Kundenkommentar im Checkout wird jetzt im sessionStorage statt im localStorage gespeichert und beim Absenden der Bestellung automatisch geleert, sodass Kommentare früherer Bestellungen nicht mehr in nachfolgende Bestellungen übernommen werden (#182)
- Zahlungsart-Auswahl und Flash-Meldungen auf der Seite zum Ändern bzw. Abschließen der Bestellzahlung behoben: Es wird jetzt die ausgewählte Zahlungsart der Bestellung statt der Zahlungsart aus dem aktiven Verkaufskanal-Kontext vorausgewählt und übermittelt, und Session-Flash-Meldungen werden oben auf der Seite angezeigt (#182)
- Optionales Formular zum Hinzufügen von Produkten per Artikelnummer unterhalb der Positionen auf der Warenkorbseite, steuerbar über die neue Einstellung `checkoutAddProductByNumberFormActive` (standardmäßig aus) (#182)
- Die Bestellübersicht im Kundenkonto zeigt jetzt die Sendungsnummern aller Lieferungen an, verlinkt mit der Tracking-URL der Versandart, sofern diese eine gültige http(s)-URL ist (#182)
- „Erneut bestellen“ in der Bestellübersicht nutzt jetzt die Shopware-Route für Nachbestellungen, sodass Verfügbarkeit, Varianten und Erweiterungen vom Shopware-Standard behandelt werden (#182)
- Die Merkzettel-Seite für Gäste lädt gespeicherte Produkte jetzt über eine eigene Theme-Komponente (`Wishlist:GuestPage`, neueste zuerst, bis zu 100 Artikel) ohne Core-Merkzettel-Plugins und entfernt nicht mehr verfügbare Produkt-IDs automatisch (#185)
- Die Seitennummerierung im Merkzettel angemeldeter Kunden lädt weitere Seiten jetzt per XHR nach (#185)
- Produktkarten auf dem Merkzettel zeigen jetzt Hersteller und Lieferinformationen an, und das Entfernen vom Merkzettel löscht die Karte direkt aus der Ansicht (sobald die letzte Karte entfernt wird, lädt die Seite neu) (#185)
- Leerer Zustand des Merkzettels behoben: Illustration und Hinweistext werden jetzt angezeigt, wenn keine Produkte gespeichert sind (#185)
- Seiten mit minimalem Header (wie Kasse und Bestellseiten im Kundenkonto) binden jetzt den Merkzettel-Owner ein, sodass Gast-Merkzettel direkt nach dem Login zusammengeführt werden (#185)
- Die Profilseite listet jetzt alle Anreden auf und zeigt Firmenfelder nur noch wie im Shopware-Standard an (Kundentyp-Auswahl aktiv, reine Firmenregistrierung oder Geschäftskunde); die Abteilung wird dort nicht mehr angezeigt und die USt-IdNr. ist Pflicht, wenn das Land der Rechnungsadresse sie verlangt (#183)
- Registrierung und Kundengruppen-Registrierung speichern jetzt die gewählte Anrede, den Kundentyp, die Firma und die USt-IdNr.; ungültige USt-IdNr. werden abgelehnt, und eine fehlgeschlagene Kundengruppen-Registrierung zeigt wieder das Kundengruppen-Formular an (#183)
- Die Seitennummerierung der Bestellübersicht im Kundenkonto wechselt jetzt die Seite (#183)
- Beim Bearbeiten einer Adresse bleibt das gespeicherte Bundesland erhalten, und das Bundesland-Feld wird angezeigt, sobald das Land ein Bundesland anzeigt oder verlangt (#183)
- Gast-Sitzungen zeigen im Kontomenü und in der Seitenleiste nur noch „Konto erstellen“ und „Gast-Sitzung beenden“, und das Profil blendet für Gäste die Zugangsdaten und das Löschen des Kontos aus (#183)
- Die Formulare zum Anlegen und Bearbeiten von Adressen zeigen Validierungsfehler des Servers jetzt an den Feldern an und behalten die eingegebenen Werte (#183)
- Die Muster für Postleitzahl und USt-IdNr. des gewählten Landes werden wie im Shopware-Standard bereits im Browser geprüft (#183)
- Das Adressformular im Adressbuch und die abweichende Lieferadresse der Registrierung bieten optionale Felder für Firma und Abteilung an, wenn die Kundentyp-Auswahl deaktiviert ist (#183)
- Neue Komponente `ViewsTheme:Address:Format` rendert Adressen im Adressformat des Landes ohne Core-Templates; Adressen in Kundenkonto, Adressbuch, Bestellungen, Kasse und Adressverwaltung nutzen sie (#183)
- Bestelldokumente werden neueste zuerst aufgelistet, unterstützen Dokumentdateien (DocumentV2) und behalten das konfigurierte Dateinamen-Suffix (#183)
- `Newsletter:Form` ließ sich nicht rendern (Aufruf der entfernten Twig-Funktion `sw_csrf()`); behoben, `lint:twig` läuft wieder fehlerfrei (#184)
- `Newsletter:Form` setzt reCAPTCHA jetzt nach jeder Antwort zurück, indem es wie der Core `onFormResponse` auslöst, sodass nach einem Serverfehler ein neues Token angefordert wird (#184)
- Der Absenden-Button blieb nach einem ungelösten reCAPTCHA v2 bei der Registrierung, der Umwandlung eines Gastkontos und anderen Theme-Formularen deaktiviert; behoben, nach dem Lösen des Captchas wird das Formular abgesendet (#184)
- Formulare mit reCAPTCHA zeigen jetzt die Core-Meldung zum Akzeptieren der technisch erforderlichen Cookies und öffnen den Cookie-Hinweis, wenn diese Zustimmung fehlt, statt ein leeres Token zu senden (#184)
- Das Basic-Captcha löst keinen Browser-Validierungsfehler mehr für sein verstecktes Prüffeld aus (#184)
- CMS-Formularelemente (Kontakt, Newsletter, Widerrufsantrag) zeigen jetzt ihre Feldfehler und Captcha-Meldungen an, stellen Datenschutz- und AGB-Links als Inline-Links dar und markieren ein fehlgeschlagenes reCAPTCHA v2 wie der Core (#184)
- Staffelpreise zeigen pro Staffel Listenpreis, Ersparnis und niedrigsten Preis wie der Core (#186)
- Verkaufseinheit und Grundpreis („Inhalt: 0,5 Liter (19,98 € / 1 Liter)“) werden jetzt auf der Produktseite und in Produktkarten angezeigt (#186)
- Die Einstellungen für Listenpreis-Zusätze (`core.listing.beforeListPriceSnippetKey` / `afterListPriceSnippetKey`) werden jetzt um Listenpreise herum ausgegeben (#186)
- Ausverkaufte Abverkaufsprodukte zeigen wie der Core nur „Nicht mehr verfügbar“: Der Hinweis auf Wiederverfügbarkeit und der Theme-Hinweis „Dieses Produkt ist derzeit nicht verfügbar.“ erscheinen nicht mehr in der Kaufbox (#186)
- Staffelpreis-Zeilen fügen kein verstecktes Screenreader-Label „Regulärer Preis:“ mehr hinzu, wie die Staffeltabelle des Core (#186)
- Das Mengenfeld in der Kaufbox hat jetzt die Core-Beschreibung für Screenreader (#186)
- Neue Option „Produkt-Header anzeigen“ in der Administration für das CMS-Kaufbox-Element (standardmäßig an); ausgeschaltet lässt die Kaufbox Produktname, Produktnummer und Bewertung weg (#186)
- Neue Plugin-Einstellung „Produktnummer auf der Produktseite anzeigen“ (`productDetailProductNumberActive`, standardmäßig an) (#186)
- Ein Klick auf die Anzahl der Bewertungen in der Kaufbox öffnet den Bewertungs-Tab und scrollt dorthin (#186)
- Ein 3D/AR-Viewer für räumliche Medien wird noch nicht unterstützt; solche Medien werden in der Produktgalerie übersprungen (#196)
- Doku: Produktkarten zeigen standardmäßig keine Beschreibung, CMS-Produktboxen und Listings berücksichtigen `displayMode`, und Zoom/Lupe in der Galerie ist bewusst kein Ziel (#186)
- Core-Icons (Pfeile des CMS-Bild-Sliders, Staging-Banner, Aktualisieren-Button des einfachen Captchas in CMS-Formularen, Noscript-Hinweis) werden nicht mehr als gefüllte Quadrate dargestellt (#188)
- Ungültige Formularfelder zeigen das Feedback-Icon wieder in der Danger-Farbe statt in Schwarz (#188)
- Die 404- und Wartungsseite zeigen wieder die Illustrationen des Core, die Wartungsseite zeigt das Theme-Logo, und beide Seiten sind eigene Komponenten des Themes mit den Texten des Core (#188)
- Hintergrundbilder von CMS-Sections laden wie im Core responsive Thumbnails statt der Originaldatei (#188)
- Galerie-Videos ohne Medientitel verwenden wie im Core den Produktnamen als Titel (#188)
- Der minimale Footer zeigt den Widerrufs-Button wie der Shopware-Core, wenn eine Widerrufsseite gesetzt und die Einstellung für den Widerrufs-Button aktiv ist (#187)
- Der Datenschutzhinweis ohne die Datenschutz-Checkbox verwendet jetzt den Informationstext des Core (`general.privacyNoticeInformation`) statt des Zustimmungstextes. Das ist eine Textänderung. Aufrufer, die ein Snippet übergeben, behalten es, und der Text mit Checkbox bleibt unverändert (#187)
- Der gesetzliche Gewährleistungshinweis erscheint auf der Bestellbestätigung und im Datenschutzhinweis der Registrierung wie im Shopware-Core: ein Absatz, der ein Modal öffnet, oder ein Inline-Block, wenn die Inline-Variante aktiv ist (#187)
- Der Inline-Gewährleistungshinweis steht in der Hauptspalte unter den Positionen, und die Grafik skaliert auf die Spalte und das Modal (#187)
- Der Link auf die gesetzlichen Gewährleistungsrechte im AGB-Block ist unterstrichen, wie die Widerrufsbelehrung und die allgemeinen Geschäftsbedingungen (#187)
- Sprunglinks zu Suche, Hauptnavigation und Produktlisting führen jetzt auf den Such-Button in der Kopfzeile, die Hauptnavigation und das Produktlisting (#201)
- Der reine Symbol-Link „Details“ auf Produktkarten hat jetzt einen zugänglichen Namen (`listing.boxProductDetails`) (#201)
- E-Mail- und Passwortfeld im Anmeldeformular der Kopfzeile behalten ihre Beschriftungen für Screenreader (`account.loginMailLabel`, `account.loginPasswordLabel`) (#201)
- Der Cookie-Hinweis übernimmt beim Laden der Seite nicht mehr den Fokus, sodass der erste Tabstopp der Sprunglink ist. Ein späteres Öffnen (`showCookieBar`) setzt den Fokus weiterhin in den Hinweis (#201)
- Beim Öffnen der Cookie-Einstellungen wandert der Fokus in die Schublade. Tab und Shift+Tab bleiben darin, auch wenn der Fokus auf dem Dialog selbst liegt. Beim Schließen, auch mit Escape, kehrt der Fokus zu dem Element zurück, das sie geöffnet hat: der Button im Cookie-Hinweis, ein Link auf die Cookie-Einstellungen oder das Element, das `ViewsTheme:Cookie:Manager:Request` gesendet hat (#205)
- Beim Öffnen des Warenkorb-Drawers wandert der Fokus in die Schublade, über den Warenkorb-Button in der Kopfzeile und nach dem Hinzufügen eines Produkts. Tab und Shift+Tab bleiben darin. Beim Schließen, auch mit Escape oder dem Schließen-Button, kehrt der Fokus zu dem Element zurück, das den Drawer geöffnet hat. Wurde dieses Element neu gerendert und ist nicht mehr vorhanden, kehrt der Fokus zum Warenkorb-Button in der Kopfzeile zurück (#207)
- Der Menü-Button in der Kopfzeile und der Filter-Button setzen `aria-expanded` und übernehmen den Fokus nur noch, wenn ihre eigene Schublade schließt. Öffnen oder Schließen des Warenkorb-Drawers markiert diese Buttons nicht mehr als geöffnet und verschiebt den Fokus nicht mehr auf sie (#207)
- Seiten ohne Produktbild teilen jetzt das Shop-Logo (`sw-logo-desktop`, sonst `page-logo`) als `og:image` und `twitter:image`. Strukturierte Daten laufen nur über JSON-LD: die unvollständigen Product-Mikrodaten auf der Produktseite wurden entfernt. Aktivieren mit `bin/console feature:enable JSON_LD_DATA` und anschließendem `bin/console cache:clear`. Das JSON-LD-Logo der Organization nutzt weiterhin nur `sw-logo-desktop` (#202)
- Produkte mit einer Herstellergarantie zeigen das EU-GARAN-Kennzeichen jetzt auf der Produktseite und auf Produktpositionen (Warenkorb, Warenkorb-Drawer, Kasse, Bestellübersicht, Bestellabschluss und Kundenkonto). Auf der Produktseite klappt das Kennzeichen inline auf. Auf Positionen öffnet es ein Modal, das über die Storefront-Route geladen wird. Ein Produkt ohne Garantie zeigt nichts (#200)
- Filtergruppen-Popovers bleiben auf einem Listing mit `layout=bar` bei `prefers-reduced-motion: reduce` nicht mehr sichtbar. Geschlossene Gruppen sind verborgen, und nur das geöffnete Panel eines Chips wird angezeigt. Reduzierte Bewegung überspringt die Überblendung (#211)
- Server-Fehlermeldungen rendern über `Form:Violation` (dieselben Snippets, derselbe Feldname und derselbe Violation-Pfad wie in Shopware) an Theme-Feldern und am Datenschutzhinweis, und die Meldung ist sichtbar (#198)
- Skip-Links am Produkt-Slider, am Cross-Selling, an der Kategorien-Übersicht und an den Produktgruppen-Tabs rendern über `Skip:Target` (#198)
- Honeypot und reCAPTCHA behalten die Core-Markup-Hooks auf den Theme-Komponenten. `Captcha:Legacy` bindet keine Storefront-Captcha-Templates mehr ein (#198)
- `ViewsTheme:Carousel` unterstützt mit `slides` eine automatische, feste oder je nach Bildschirmbreite unterschiedliche Anzahl sichtbarer Elemente (`base`, `sm`, `md`, `lg`, `xl`, `xxl`). Die responsiven Werte werden über einen `<style>`-Block im Dokumentkopf auf die Theme-Breakpoints (`sw-breakpoint-*` in der Theme-Konfiguration) abgebildet. Für Bilder in voller Breite `:slides="1" gap="none"` verwenden
- Der CMS-Bild-Slider nutzt `ViewsTheme:Carousel` mit Bildern in voller Breite, konfigurierbaren Pfeilen und Punkten sowie Autoplay, das die Einstellung für reduzierte Bewegung berücksichtigt
- Die Pfeile zurück/weiter des Produkt-Karussells bleiben auf den Produktbildern zentriert und überdecken auf Mobilgeräten nicht mehr die Produkttitel
- Suchvorschlagskarten unterschiedlicher Höhe beginnen in derselben Zeile an derselben Oberkante
- Lazy geladene Bilder auf Produktkarten behalten ihre Fläche, bis sie geladen sind, statt auf 0px zusammenzufallen, sodass das Layout nicht mehr springt; im Anzeigemodus "standard" verwendet der Platzhalter ein quadratisches Seitenverhältnis
- Der Home-Link in der Desktop-Navigation ist nur noch auf der Startseite als aktiv markiert, nicht mehr auf Warenkorb-, Konto-, Such-, CMS- oder Fehlerseiten
- Produktboxen zeigen den prozentualen Rabatt nur im Badge auf dem Produktbild. Auf Produktdetailseiten und in Suchvorschlägen bleibt die Prozentangabe neben dem Preis erhalten.
- Das Produkt-Karussell legt Steuerung und Produktbilder in eine gemeinsame Subgrid-Zeile, sodass die Pfeile zurück/weiter bei jedem Seitenverhältnis ohne feste Höhe auf der Bildfläche zentriert bleiben
- Komponenten-Styles folgen im gesamten Repository den ViewsTheme-Konventionen: Mit Bootstrap ausdrückbare Deklarationen wurden aus dem Komponenten-CSS in CVA-Slots verschoben, Laufzeitwerte aus dem CMS werden als eigene `--vi-*`-Tokens ausgegeben, allgemeine Tokens wurden in komponentenbezogene Namen umbenannt und fest eingetragene `em`/`rem`-Längen ersetzt
- Die Kategorien-Übersicht lädt Thumbnails, die zur gerenderten Kartengröße passen und bei `object-fit: cover` zur Quellbreite, die nötig ist, um bei breiten Bildern die Höhe des 4:3-Rahmens zu füllen. Die anfänglichen `sizes` werden je Theme-Breakpoint geschätzt, und ein ResizeObserver passt sie an die gemessene Kartengröße an, wenn sich das Grid ändert (#229)
- In schmalen Kaufboxen zeigt `VariantsGrid` Stückpreise einzeilig an und schneidet dreistellige Mengen nicht mehr ab (#232)
- `ViewsTheme:Analytics` ersetzt das Shopware-Core-Plugin `GoogleAnalytics` und dessen DOM-Hooks. Die Komponente berücksichtigt alle Analytics-Einstellungen des Verkaufskanals und sendet Ereignisse über das Google-Tag (`G-`) oder den Google Tag Manager (`GTM-`). Der Kopfbereich der Bestellbestätigung enthält kein Tracking-Markup mehr (#231)
- Das GA4-Tracking erfasst alle Analytics-Ereignisse aus Shopware 6.7.17 sowie `select_item`, `add_to_wishlist`, `remove_from_wishlist`, `login` und `sign_up`. Ein einziges `add_to_cart`-Ereignis meldet die bestätigten Mengenerhöhungen aller ausgewählten Varianten, auch über mehrere Seiten hinweg (#231)
- Im Consent Mode v2 gelten zunächst alle Einwilligungen als verweigert, auch bei deaktiviertem Shopware-Cookie-Banner. Externe CMPs können `updateConsent` auf jeder Seite und bei jeder Änderung der Einwilligung aufrufen. Erst mit der Einwilligung in Analytics werden Tags geladen und Ereignisse gesendet. Die Speicherung der GCLID und Enhanced Conversions erfordern zusätzlich die Einwilligung in Werbung (#231)
- Die Update-Anleitung beschreibt die **Breaking Changes** für Child-Themes und Plugins. Die Theme-Überschreibung von `layout_head_javascript_tracking` beibehalten und kopiertes Tracking-Markup sowie das Inline-Skript der Bestellbestätigung entfernen. Listener für das Absenden von Kaufformularen und für bisherige Suchereignisse auf `ViewsTheme:Analytics:Event` umstellen (#231)
- Die Icon-Dokumentation stellt klar, dass `sw_icon` einen Shopware-Core-Namen wie `checkmark` benötigt. Für das ViewsTheme-Icon `vi_icon('check')` verwenden (#233)

# 2.2.2

**Changelog**
- Preisanzeige für Hauptprodukte mit Varianten in Listings und Suche behoben: Der „Ab“-Zusatz erscheint jetzt auch dann, wenn das Hauptprodukt denselben Preis wie die günstigste Variante hat, andere Varianten aber abweichen, und Regelpreise am Hauptprodukt überschreiben nicht mehr den günstigsten Variantenpreis

# 2.2.1

**Changelog**
- Die Meteor-Admin-App (`src/Resources/app/meteor-app`) ist jetzt als npm-Workspace in der Root-`package.json` mit einer gemeinsamen `package-lock.json` eingebunden, sodass `shopware-cli` und `bin/build-administration.sh` ihre Laufzeit-Abhängigkeiten (`vue`, `vue-i18n`, `@shopware-ag/meteor-*`) bei CI- und lokalen Administration-Builds automatisch ohne shop-spezifische Konfiguration installieren

# 2.2.0

**Hinweise zum Update**
- **Mindestversion von Shopware:** ViewsTheme benötigt jetzt Shopware `>= 6.7.14` (`shopware/core` und `shopware/storefront` `^6.7.14`) für die Meteor-Admin-App-Unterstützung.
- Die Administration-Oberfläche für die eigenen Erlebniswelten-Elemente wird jetzt als Meteor-Admin-App (`src/Resources/app/meteor-app/`) ausgeliefert. Das eigene Modul `views-theme-settings` und die Komponente `views-theme-icon` wurden entfernt und durch eine direkte Verknüpfung zur nativen Plugin-Konfiguration von Shopware (`sw.extension.config`) ersetzt. Die Administrations-Snippets sind von `src/Resources/app/administration/src/snippet/` nach `src/Resources/app/meteor-app/snippet/` umgezogen. Beim Update muss die Administration neu gebaut werden (`bin/build-administration.sh`).
- `Product:Carousel` setzt kein Inline-`style="--vi-carousel-item-w: …"` mehr am Root-Element, sondern nimmt optional das Prop `slotId` entgegen und gibt eine gezielte `<style>`-Regel für `[data-cms-element-id="…"]` aus. Eigene Templates, die `Product:Carousel` direkt mit `itemWidth` einbinden, müssen zusätzlich `slotId` übergeben (oder `--vi-carousel-item-w` per CSS setzen).

**Changelog**
- Neuer Erlebniswelten-Block und -Element „Produktgruppen-Tabs“ (`views-product-groups-tab`, Kategorie Commerce): zeigt mehrere dynamische Produktgruppen oder Kategorien als Tabs mit Produkt-Karussell und optionalem „Zur Kategorie“-Button (#180)
- Neuer Erlebniswelten-Block und -Element „Kategorien-Übersicht“ (`views-categories-overview`, Kategorie Commerce): zeigt ausgewählte Kategorien als verlinkte Karten mit Bild (oder Platzhalter) und Namen in einem responsiven Raster (#180)
- Die Layout-Einstellungen für Erlebniswelten-Sektionen bieten jetzt neben dem Abstand auch horizontale und vertikale Innenabstände je Viewport (Innenabstand X / Innenabstand Y) sowie eine Theme-Auswahl für semantische Hintergrundfarben (`Standard`, `Hell`, `Dunkel`, `Primär`, `Sekundär`) (#180)
- Die ViewsTheme-Einstellungen in der Administration öffnen über Einstellungen → Erweiterungen → Views Theme jetzt direkt die native Plugin-Konfiguration von Shopware (#180)
- Anleitung zum Erweitern von ViewsTheme für Child-Themes und Plugins ergänzt (`docs/extending.md`) (#181)

# 2.1.0

**Hinweise zum Update**
- Das Formular des Varianten-Grids nutzt nicht mehr Shopwares `data-add-to-cart`. Das JS von `VariantsGrid:Container` schickt das Formular jetzt über den Theme-Warenkorb (`ViewsTheme:Cart:Add`), sodass sich nach dem Hinzufügen der Warenkorb-Drawer öffnet. Child-Themes, die den `form`-Block des Grids überschreiben und noch `data-add-to-cart="true"` setzen, müssen das Attribut entfernen.
- `ViewsTheme:Cart:Add` nimmt optional eine `url` an. Ist sie gesetzt, sendet der Warenkorb die Formulardaten dorthin statt an `frontend.checkout.line-item.add`.
- `page.extensions.viewsTheme.variantsGrid` ist jetzt ein `Webflare\ViewsTheme\Struct\VariantsGrid` statt eines `ArrayStruct`. Der Zugriff in Twig (`variantsGrid.variants`, …) bleibt gleich; PHP-Code, der mit `->get('…')` gelesen hat, muss die Getter verwenden.
- Child-Themes, die den `buy`-Block von `Product:BuyContainer` überschreiben und `VariantsGrid:Container` selbst einbinden, sollten zusätzlich `selectedOptionIds` und `optionsParameter` aus `variantsGrid` übergeben. Ohne sie zeigt ein gefilterter Link die richtigen Zeilen, aber keine ausgewählten Filteroptionen.
- `VariantsLoader::extractConfiguratorGroups()` wurde entfernt. Die Spalten des Grids kommen jetzt aus den Optionsgruppen aller sichtbaren Varianten (`VariantsLoader::loadOptionGroupsByParentId()`), und `VariantsLoader` erhält `property_group_option.repository` als zweites Argument.
- Während Zeilen laden, sitzt die Klasse `is-loading` auf dem Formular des Grids (`.variants-grid-form`) statt auf `.variants-grid-container`, damit der neue Filter bedienbar bleibt. Child-Theme-Styles für den alten Selektor müssen umziehen.
- `Navigation:Bar` rendert die `<ul>` `vi-navigation-bar__list` nicht mehr: Die Einträge liegen direkt im `<nav>`, das jetzt das Flex-Layout trägt (`flex-wrap align-items-center gap-1`). `Navigation:Bar:Item` rendert ein `<div>` statt eines `<li>`. Child-Themes, die der Bar den CVA-Schlüssel `list` oder `list:`-Attribute übergeben oder `.vi-navigation-bar__list` / `li.vi-navigation-bar-item` stylen, müssen diese auf das Root-Element bzw. `.vi-navigation-bar-item` umstellen.

**Changelog**
- Das Varianten-Grid lässt sich filtern: ein Dropdown pro Optionsgruppe (zum Beispiel Farbe und Größe), in dem mehrere Optionen gewählt werden können. Es werden nur passende Varianten gelistet, eingegebene Mengen bleiben erhalten, und die gefilterte Ansicht lässt sich als Link teilen
- Das Gutscheincode-Feld in der Warenkorb-Seitenleiste und im Warenkorb-Drawer lässt sich in den Plugin-Einstellungen ausblenden
- Der Widerrufshinweis über dem AGB-Hinweis auf der Bestellbestätigungsseite lässt sich in den Plugin-Einstellungen ausblenden
- Das Hinzufügen von Produkten aus dem Varianten-Grid auf der Produktseite funktioniert wieder: Die gewählten Varianten landen im Warenkorb und der Warenkorb-Drawer öffnet sich (#178)
- Beschriftungen und Hilfetexte der Theme-Einstellungen kommen jetzt aus Administrations-Snippets statt aus Inline-Übersetzungen in der `theme.json`, die Shopware 6.7 als veraltet markiert. Auf Deutsch und Englisch lauten sie wie bisher (#156)

# 2.0.0

**Hinweise zum Update**
- **Breaking Change:** ViewsTheme ist von Fyrst zu Webflare umgezogen. Das Composer-Paket heißt jetzt `webflare/views-theme`, der PHP-Namespace `Webflare\ViewsTheme`. Shops mit 1.x müssen das Composer-Paket wechseln und den Plugin-Eintrag in der Datenbank einmalig anpassen, nachdem der neue Code ausgerollt ist und bevor `plugin:refresh` läuft. Ohne diesen Schritt wird das Theme nicht geladen und `plugin:refresh` schlägt fehl. Folge der Upgrade-Anleitung: https://github.com/webflare-sh/views-theme/blob/master/UPGRADE-2.0.md
- PHP-Code und Service-Konfiguration in Child-Themes oder Plugins, die auf Klassen oder Service-IDs aus `Fyrst\ViewsTheme` verweisen, müssen stattdessen `Webflare\ViewsTheme` verwenden. Anpassungen in Twig, SCSS, JS und Snippets brauchen keine Änderung. Die Theme-Zuweisung, die Theme-Einstellungen und die Plugin-Konfiguration bleiben erhalten.
- Der Theme-Hinweis im Footer verlinkt jetzt auf webflare.sh. Shops, die ein eigenes `brand` übergeben, behalten ihren Hinweis.

**Changelog**
- ViewsTheme wird jetzt von Webflare herausgegeben: Composer-Paket `webflare/views-theme`, Repository https://github.com/webflare-sh/views-theme
- Der Theme-Hinweis im Footer lautet „Webflare“ und verlinkt auf https://webflare.sh

# 1.1.5

**Hinweise zum Update**
- Child-Themes können die Bootstrap-Sass-Variablen von ViewsTheme (Radius, Innenabstand, Schriftgrößen und Farben von Buttons und Eingabefeldern, Spacer, Breakpoints, ...) jetzt in einer Datei ändern, die in ihrer `style`-Liste vor `@ViewsTheme` steht. Werte, die ein Child-Theme dort schon gesetzt hat und die bisher wirkungslos waren, greifen jetzt. Eine `$utilities`-Map des Child-Themes wird mit den Utilities von ViewsTheme zusammengeführt, statt ignoriert zu werden.

**Changelog**
- Child-Themes können den Radius von Buttons und Eingabefeldern und die übrigen Bootstrap-Einstellungen von ViewsTheme ändern, ohne das kompilierte CSS zu überschreiben

# 1.1.4

**Hinweise zum Update**
- Der Produkt-Slider der Erlebniswelten und das Cross-Selling auf der Produktseite verwenden jetzt das Karussell des Themes statt des Shopware-Sliders. Die Slider-Einstellungen für Autoplay, Geschwindigkeit, Rahmen, vertikale Ausrichtung, Darstellungsmodus und Pfeilposition werden nicht mehr verwendet. Template-Anpassungen der inneren `element_product_slider_*`-Blöcke greifen nicht mehr; erweitere stattdessen `Product:Carousel` oder den neuen Block `element_product_slider_carousel`.
- Das Cross-Selling auf der Produktseite verwendet jetzt die Tabs des Themes (`Cms:CrossSelling`). Template-Anpassungen der inneren `cms_element_cross_selling_*`-Blöcke greifen nicht mehr; erweitere stattdessen `Cms:CrossSelling`.
- Die Bildergalerie verwendet für ihre Slides jetzt das Karussell des Themes. Die JS-Komponente `ViewsTheme:Gallery:Canvas` (`Canvas.js`, `goTo`) wurde entfernt: rufe stattdessen `select(index)` auf der `Gallery`-Instanz auf. Die Nests von `Gallery:Canvas` heißen jetzt `carousel:*`, `item:*` und `slide:*` statt `track:*`. `Gallery:Slide` hat kein Prop `total` und keine Slide-Rolle und -Beschriftung mehr; beides trägt jetzt das umgebende Karussell-Element, dessen Beschriftung „1 von 6“ statt „Zeige Bild 1 von 6“ lautet.

**Changelog**
- Neues Produkt-Karussell für den Produkt-Slider und das Cross-Selling: Produkte lassen sich wischen oder scrollen, die Vor-/Zurück-Buttons verschwinden, wenn alle Produkte Platz haben
- Die Produkt-Bildergalerie nutzt die Wisch-Spur des Karussells. Sie sieht aus und funktioniert wie bisher: Vorschaubilder und Punkte folgen deinem Wischen, und das aktuelle Bild bleibt an seinem Platz, wenn du das Fenster vergrößerst oder das Smartphone drehst
- Cross-Selling-Tabs und ihre Produkte werden auf allen Bildschirmgrößen angezeigt; auf Smartphones wandern sie nicht mehr in ein Seitenmenü
- Die Browser-Konsole zeigt die Warnung „Init method has to be implemented.“ in Kategorie-Listings und auf anderen Seiten mit Filtern oder dem Newsletter-Formular nicht mehr an

# 1.1.3

**Hinweise zum Update**
- Die JS-Komponente `Navigation:Flyout` (`Flyout.js`) und ihre Open-/Close-Events wurden entfernt. `Navigation:Bar` verwaltet die Flyouts jetzt selbst. Anpassungen, die sich in die Flyout-Komponente eingehängt haben, müssen stattdessen `Navigation:Bar` verwenden.
- Die Route des Navigations-Flyouts akzeptiert nur noch eine 32-stellige hexadezimale Kategorie-ID.

**Changelog**
- Das Navigations-Flyout schließt sich jetzt, wenn du mit der Maus über einen Menüpunkt ohne Flyout oder über leeren Platz in der Leiste fährst
- Produktfilter erscheinen in Kategorie-Listings wieder. CMS-Elemente erhalten wieder den Seitenkontext und bleiben nicht mehr leer, sodass ihr Block nicht mehr ausgeblendet wird

# 1.1.2

**Hinweise zum Update**
- **Verhaltensänderung:** Das Storefront-Logo verwendet die geerbten Storefront-Felder `sw-logo-desktop` / `sw-logo-tablet` / `sw-logo-mobile` nicht mehr. Setze `page-logo` in den Theme-Einstellungen unter Medien. Ist `page-logo` leer, erscheint das mitgelieferte Views-Logo. Favicon und Open-Graph-Bilder bleiben unverändert und nutzen weiter die Storefront-Felder `sw-logo-*`.
- **Entfernt:** die Route `/vi/search/overlay` (`frontend.views-theme.search.overlay`) und das Prop `overlayUrl` von `Search:Action`. Das Such-Overlay wird jetzt mit der Seite ausgeliefert. Anpassungen, die das Overlay über diese Route geändert haben, müssen stattdessen `Search:Overlay` erweitern.

**Changelog**
- Ein leeres `page-logo` zeigt jetzt das mitgelieferte Views-Logo statt des Shopware-Demo-Logos aus `sw-logo-*`
- Die Schrift Figtree wird vorab geladen und startet damit sofort statt erst nach dem Theme-Stylesheet
- Die Produktbildgalerie platziert das Bild nicht mehr falsch, wenn ein Produkt nur ein Bild hat
- Navigations-Schublade, Navigations-Flyout, Vollbild-Galerie, Kategorie-Listing und Kategorie-Filterschublade werden jetzt im HTTP-Cache gespeichert und öffnen sich bei wiederholten Aufrufen schneller
- Die Warenkorb-Schublade öffnet sich sofort beim Klick und zeigt einen Ladeindikator, bis der Warenkorb geladen ist
- Das Such-Overlay öffnet sich sofort, ohne Anfrage an den Server

# 1.1.1

**Changelog**
- Verzögert geladene Overlays, Schubladen, die Adressverwaltung und das Navigations-Flyout öffnen sich beim ersten Klick, auch wenn die Produktions-Assets noch nicht im Cache liegen

# 1.1.0

**Hinweise zum Update**
- Die Theme-Einstellungen wurden umbenannt und neu gruppiert. In Version 1.0.0 gesetzte Farben, Schriften und Logos werden nicht übernommen: Prüfe die Theme-Einstellungen nach dem Update und trage sie erneut ein
- Das Theme hat keine eigenen Logos für Tablet und Mobil, kein Teilen-Icon, kein Favicon und keine Tertiärfarbe mehr
- Storefront- und Administrations-Assets nach dem Update neu bauen und kompilieren

**Changelog**
- Die Theme-Einstellungen sind in die Tabs Farben, Typografie und Medien gruppiert, mit neuen Optionen für Statusfarben, Hintergründe von Header, Seite und Footer, Rahmenfarbe, Eckenradius, Abstände, Icon-Größen, Überschriftengrößen und Breakpoints
- Die Logo-Breite lässt sich für Mobil, Tablet und Desktop getrennt einstellen
- Neu gestalteter Header: Sprach- und Währungswechsel sitzen auf großen Bildschirmen bei den Header-Aktionen
- Neu gestalteter Footer mit Newsletter-Anmeldung, Shop-Adresse und Kontakt-Buttons für Telefon, E-Mail und Kontaktformular (neue Einstellungen für Shop-Informationen)
- Neu gestalteter Cookie-Hinweis und neu gestaltete Cookie-Einstellungen, die sich jetzt in einer Schublade öffnen
- Neu gestalteter Nach-oben-Button
- Neu gestaltete Warenkorbseite mit optionaler Versandkostenberechnung in der Warenkorb-Seitenleiste und der Warenkorb-Schublade (Plugin-Einstellung)
- Registrierung, Bestellbestätigung und Abschlussseite der Kasse nutzen ein gemeinsames Layout, mit Auswahlkarten für Zahlungs- und Versandarten, die Versandpreise anzeigen
- Optionaler Lieferzeitraum in der Zusammenfassung der Kasse (Plugin-Einstellung)
- Adressen werden in der Kasse in einer neu gestalteten Adressverwaltung geändert
- Der minimale Kassen-Header führt zurück zum Warenkorb
- Anmeldung und Registrierung teilen sich eine Seite mit Tabs
- Kunden können ihre Bestellhistorie nach Status und Datum filtern und eine frühere Bestellung wiederholen
- Neu gestaltete Seiten im Kundenkonto
- Neu gestaltete Variantenauswahl auf der Produktseite, mit Hinweis und Lieferhinweis, wenn ein Produkt nicht kaufbar ist
- Überarbeitete Darstellung aktiver Filter und des Filter-Zurücksetzens
- Erlebniswelten: Der Abstand zwischen Sektionen lässt sich im Layout-Editor je Viewport einstellen
- Eigene Einstellungsseite für das Views Theme in der Administration, mit Plugin-Icon und Theme-Vorschaubild
- Neu gestaltete Formularfelder, Checkboxen und Radiobuttons

# 1.0.0

**Changelog**
- Erste stabile Version des ViewsTheme-Storefronts für Shopware 6.7.11 und neuer
- Produktlisting, Produktdetailseite, Warenkorb, Kasse, Kundenkonto und Footer wurden neu gestaltet
- Das Produktlisting enthält Filter, Sortierung und Seitennummerierung
- Die Produktdetailseite enthält eine Bildergalerie, eine Kaufbox und Bewertungen
- Optionales Variantenraster auf der Produktseite, um mehrere Varianten in den Warenkorb zu legen (Plugin-Einstellung)
- Optionales Wunschlieferdatum in der Kasse, das an der Bestellung gespeichert wird (Plugin-Einstellung)
- Der Warenkorb kann in einer Schublade geöffnet und auf einer eigenen Seite bearbeitet werden
- Die Suche öffnet sich als Overlay; die Desktop-Navigation nutzt ein Flyout, die mobile Navigation eine Schublade
- Sprache und Währung können gewechselt werden
- Adressen lassen sich in der Kasse und im Kundenkonto verwalten
- Der Merkzettel wird unterstützt

OHJELMISTOPROJEKTIN SUUNNITELMA
Projektin nimi:  quiz
Aloitus päivämäärä: 16.11.26
Viimeksi päivitetty: 2.12.26
Versionumero: 0.9.3
Laatija(t): Kasper (projektipäällikkö), Lenni (Frontend), Mico (Backend).
(lue editissä)

1.	Yhteenveto ja Esittely
1.1.	Projektin kuvaus
käyttäjäystävällinen kysymyspeli, jossa opettajat voivat hallinnoida kysymyksiä ja opiskelijat testata osaamistaan eri aihealueilla. Sovelluksen tulee sisältää kaksi päätoiminnallisuutta: pelinäkymä opiskelijoille ja hallintapaneeli opettajille. opettajat voivat luoda ja postaa omia kysymyspaketteja. oppilaat voivat hakea ja suorittaa paketteja.
1.2. Projektin tavoitteet
Projekti on toimiva 25.11 mennessä.
1.3. Sidosryhmät
•	Koulu, opettaja ja tiimi

1.4.Vaatimukset.
•	Sivusto toimii virheetömästi.
•	Projekti kuvaus on täytetty.

 
 Tiimin työnjako
Tehtävä	              Kasper	Lenni	Mico
Sprintin suunnittelu	  R      	C  	C
Tietokannan suunnittelu	  R      	c  	I
API-toteutus	          I	      	I   R
UI-suunnittelu	          I	     	R	I
Testaus					  c      	R	C
Dokumentointi	          R		    I	I
Demo ja retrospektiivi	  i		    C	R
R = Responsible, A = Accountable, C = Consulted, I = Informed




-----------------------ER----------------------
•	 Pakollinen yksi–moni -suhteet, esimerkiksi kysymyspaketti --> kysymys.
•	Valinnainen yksi–moni -suhteet kahdessa kohdassa: aihealue --> kysymyspaketti ja vastausvaihtoehto  pelivastaus. Nämä vastaavat SQL:n valinnaisia viiteavaimia (aihealue_id, valittu_id).

-----------------Asennus------------------
Sivusto toimii Dockerin kautta.

-----------------Tietokannan päivitys--------------------------------
Jos tietokanta on alustettu ennen salasanan hash-saraketta, suorita kerran
tiedosto migrations/20261125_add_salasana_hash.sql tietokantaan
Luokka_Tietokanta. Uusissa tietokannoissa sarake tulee Luokka_Tietokanta.sql-tiedostosta.



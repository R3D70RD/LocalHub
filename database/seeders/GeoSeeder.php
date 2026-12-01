<?php

namespace Database\Seeders;

use App\Models\Pays;
use App\Models\Quartier;
use App\Models\Region;
use App\Models\Ville;
use App\Support\Geohash;
use Illuminate\Database\Seeder;

/**
 * Semence la hiérarchie géographique de lancement : Canada -> provinces et
 * territoires -> grandes municipalités -> quartiers.
 *
 * Idempotent : peut être relancé sans dupliquer les lignes (`updateOrCreate`).
 * Les coordonnées des quartiers sont approximatives (centroïdes connus ou
 * arrondis) : elles servent surtout au géocodage inverse et à l'affichage.
 */
class GeoSeeder extends Seeder
{
    public function run(): void
    {
        $canada = Pays::updateOrCreate(
            ['code' => 'CA'],
            [
                'nom_fr' => 'Canada',
                'nom_en' => 'Canada',
                'devise' => 'CAD',
                'indicatif_tel' => '+1',
                'actif' => true,
            ],
        );

        $regions = [
            'QC' => ['Québec', 'Quebec'],
            'ON' => ['Ontario', 'Ontario'],
            'BC' => ['Colombie-Britannique', 'British Columbia'],
            'AB' => ['Alberta', 'Alberta'],
            'MB' => ['Manitoba', 'Manitoba'],
            'SK' => ['Saskatchewan', 'Saskatchewan'],
            'NS' => ['Nouvelle-Écosse', 'Nova Scotia'],
            'NB' => ['Nouveau-Brunswick', 'New Brunswick'],
            'NL' => ['Terre-Neuve-et-Labrador', 'Newfoundland and Labrador'],
            'PE' => ['Île-du-Prince-Édouard', 'Prince Edward Island'],
            'YT' => ['Yukon', 'Yukon'],
            'NT' => ['Territoires du Nord-Ouest', 'Northwest Territories'],
            'NU' => ['Nunavut', 'Nunavut'],
        ];

        $regionParCode = [];

        foreach ($regions as $code => [$nomFr, $nomEn]) {
            $regionParCode[$code] = Region::updateOrCreate(
                ['id_pays' => $canada->id_pays, 'code' => $code],
                ['nom_fr' => $nomFr, 'nom_en' => $nomEn, 'actif' => true],
            );
        }

        // [code région, nom_fr, nom_en, latitude, longitude, préfixe postal]
        $villes = [
            // Québec
            ['QC', 'Montréal', 'Montreal', 45.501900, -73.567400, 'H'],
            ['QC', 'Québec', 'Quebec City', 46.813900, -71.208000, 'G'],
            ['QC', 'Laval', 'Laval', 45.606600, -73.712400, 'H'],
            ['QC', 'Longueuil', 'Longueuil', 45.531200, -73.518100, 'J'],
            ['QC', 'Gatineau', 'Gatineau', 45.476500, -75.701300, 'J'],
            ['QC', 'Sherbrooke', 'Sherbrooke', 45.404200, -71.892900, 'J'],
            ['QC', 'Trois-Rivières', 'Trois-Rivieres', 46.343200, -72.547700, 'G'],
            ['QC', 'Saguenay', 'Saguenay', 48.428100, -71.068500, 'G'],
            ['QC', 'Lévis', 'Levis', 46.803300, -71.178000, 'G'],
            ['QC', 'Terrebonne', 'Terrebonne', 45.700000, -73.633300, 'J'],
            ['QC', 'Brossard', 'Brossard', 45.459800, -73.465700, 'J'],
            ['QC', 'Saint-Jérôme', 'Saint-Jerome', 45.780000, -74.003600, 'J'],
            ['QC', 'Repentigny', 'Repentigny', 45.742200, -73.450000, 'J'],
            ['QC', 'Drummondville', 'Drummondville', 45.883300, -72.483300, 'J'],
            ['QC', 'Saint-Jean-sur-Richelieu', 'Saint-Jean-sur-Richelieu', 45.307100, -73.262600, 'J'],
            ['QC', 'Granby', 'Granby', 45.400000, -72.733300, 'J'],
            ['QC', 'Blainville', 'Blainville', 45.670000, -73.880000, 'J'],
            ['QC', 'Mirabel', 'Mirabel', 45.650000, -74.083300, 'J'],
            ['QC', 'Châteauguay', 'Chateauguay', 45.383300, -73.750000, 'J'],
            ['QC', 'Victoriaville', 'Victoriaville', 46.050000, -71.966700, 'G'],
            // Ontario
            ['ON', 'Toronto', 'Toronto', 43.653200, -79.383200, 'M'],
            ['ON', 'Ottawa', 'Ottawa', 45.421500, -75.697200, 'K'],
            ['ON', 'Mississauga', 'Mississauga', 43.589000, -79.644100, 'L'],
            ['ON', 'Brampton', 'Brampton', 43.731500, -79.762400, 'L'],
            ['ON', 'Hamilton', 'Hamilton', 43.255700, -79.871100, 'L'],
            ['ON', 'London', 'London', 42.984900, -81.245300, 'N'],
            ['ON', 'Kitchener', 'Kitchener', 43.451600, -80.492500, 'N'],
            ['ON', 'Windsor', 'Windsor', 42.314900, -83.036400, 'N'],
            ['ON', 'Markham', 'Markham', 43.856100, -79.337000, 'L'],
            ['ON', 'Vaughan', 'Vaughan', 43.836100, -79.498300, 'L'],
            ['ON', 'Richmond Hill', 'Richmond Hill', 43.882800, -79.440300, 'L'],
            ['ON', 'Oakville', 'Oakville', 43.467500, -79.687700, 'L'],
            ['ON', 'Burlington', 'Burlington', 43.325500, -79.799000, 'L'],
            ['ON', 'Greater Sudbury', 'Greater Sudbury', 46.491700, -80.993000, 'P'],
            ['ON', 'Oshawa', 'Oshawa', 43.897100, -78.865800, 'L'],
            ['ON', 'Barrie', 'Barrie', 44.389400, -79.690300, 'L'],
            ['ON', 'Kingston', 'Kingston', 44.231200, -76.486000, 'K'],
            ['ON', 'Guelph', 'Guelph', 43.544800, -80.248200, 'N'],
            // Colombie-Britannique
            ['BC', 'Vancouver', 'Vancouver', 49.282700, -123.120700, 'V'],
            ['BC', 'Victoria', 'Victoria', 48.428400, -123.365600, 'V'],
            ['BC', 'Surrey', 'Surrey', 49.191300, -122.849000, 'V'],
            ['BC', 'Burnaby', 'Burnaby', 49.248800, -122.980500, 'V'],
            ['BC', 'Richmond', 'Richmond', 49.166600, -123.133600, 'V'],
            ['BC', 'Kelowna', 'Kelowna', 49.888000, -119.496000, 'V'],
            ['BC', 'Abbotsford', 'Abbotsford', 49.050400, -122.304500, 'V'],
            ['BC', 'Nanaimo', 'Nanaimo', 49.165900, -123.940100, 'V'],
            ['BC', 'Kamloops', 'Kamloops', 50.674500, -120.327300, 'V'],
            ['BC', 'Prince George', 'Prince George', 53.917100, -122.749700, 'V'],
            // Alberta
            ['AB', 'Calgary', 'Calgary', 51.044700, -114.071900, 'T'],
            ['AB', 'Edmonton', 'Edmonton', 53.546100, -113.493800, 'T'],
            ['AB', 'Red Deer', 'Red Deer', 52.268100, -113.811200, 'T'],
            ['AB', 'Lethbridge', 'Lethbridge', 49.695600, -112.845100, 'T'],
            ['AB', 'Fort McMurray', 'Fort McMurray', 56.726400, -111.381000, 'T'],
            ['AB', 'Medicine Hat', 'Medicine Hat', 50.040500, -110.676400, 'T'],
            ['AB', 'Grande Prairie', 'Grande Prairie', 55.170700, -118.794700, 'T'],
            // Manitoba
            ['MB', 'Winnipeg', 'Winnipeg', 49.895100, -97.138400, 'R'],
            ['MB', 'Brandon', 'Brandon', 49.848300, -99.950100, 'R'],
            ['MB', 'Steinbach', 'Steinbach', 49.525800, -96.684500, 'R'],
            // Saskatchewan
            ['SK', 'Regina', 'Regina', 50.445200, -104.618900, 'S'],
            ['SK', 'Saskatoon', 'Saskatoon', 52.133200, -106.670000, 'S'],
            ['SK', 'Prince Albert', 'Prince Albert', 53.203300, -105.753100, 'S'],
            ['SK', 'Moose Jaw', 'Moose Jaw', 50.393400, -105.534400, 'S'],
            // Nouvelle-Écosse
            ['NS', 'Halifax', 'Halifax', 44.648800, -63.575200, 'B'],
            ['NS', 'Dartmouth', 'Dartmouth', 44.671400, -63.577100, 'B'],
            ['NS', 'Sydney', 'Sydney', 46.136800, -60.194200, 'B'],
            ['NS', 'Truro', 'Truro', 45.366700, -63.283300, 'B'],
            // Nouveau-Brunswick
            ['NB', 'Moncton', 'Moncton', 46.087800, -64.778200, 'E'],
            ['NB', 'Saint John', 'Saint John', 45.273300, -66.063300, 'E'],
            ['NB', 'Fredericton', 'Fredericton', 45.963600, -66.643100, 'E'],
            ['NB', 'Dieppe', 'Dieppe', 46.100000, -64.750000, 'E'],
            // Terre-Neuve-et-Labrador
            ['NL', "St. John's", "St. John's", 47.561500, -52.712600, 'A'],
            ['NL', 'Corner Brook', 'Corner Brook', 48.950000, -57.950000, 'A'],
            ['NL', 'Gander', 'Gander', 48.956800, -54.608300, 'A'],
            // Île-du-Prince-Édouard
            ['PE', 'Charlottetown', 'Charlottetown', 46.238200, -63.131100, 'C'],
            ['PE', 'Summerside', 'Summerside', 46.395900, -63.787600, 'C'],
            // Territoires
            ['YT', 'Whitehorse', 'Whitehorse', 60.721200, -135.056800, 'Y'],
            ['NT', 'Yellowknife', 'Yellowknife', 62.454000, -114.371800, 'X'],
            ['NU', 'Iqaluit', 'Iqaluit', 63.746700, -68.517000, 'X'],
        ];

        $villeParNom = [];

        foreach ($villes as [$codeRegion, $nomFr, $nomEn, $latitude, $longitude, $prefixe]) {
            $villeParNom[$nomFr] = Ville::updateOrCreate(
                ['id_region' => $regionParCode[$codeRegion]->id_region, 'nom_fr' => $nomFr],
                [
                    'nom_en' => $nomEn,
                    'prefixe_postal' => $prefixe,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'actif' => true,
                ],
            );
        }

        // Quartiers et secteurs par ville. Les coordonnées sont approximatives.
        // [nom_fr, nom_en, latitude du centroïde, longitude du centroïde]
        $quartiers = [
            'Montréal' => [
                ['Ahuntsic-Cartierville', 'Ahuntsic-Cartierville', 45.5560, -73.6650],
                ['Anjou', 'Anjou', 45.6100, -73.5550],
                ['Côte-des-Neiges–Notre-Dame-de-Grâce', 'Cote-des-Neiges–Notre-Dame-de-Grace', 45.4780, -73.6280],
                ['Lachine', 'Lachine', 45.4320, -73.6760],
                ['LaSalle', 'LaSalle', 45.4280, -73.6320],
                ['Le Plateau-Mont-Royal', 'Le Plateau-Mont-Royal', 45.5200, -73.5800],
                ['Le Sud-Ouest', 'Le Sud-Ouest', 45.4830, -73.5830],
                ["L'Île-Bizard–Sainte-Geneviève", "L'Ile-Bizard–Sainte-Genevieve", 45.4880, -73.8760],
                ['Mercier–Hochelaga-Maisonneuve', 'Mercier–Hochelaga-Maisonneuve', 45.5600, -73.5400],
                ['Montréal-Nord', 'Montreal-North', 45.6000, -73.6330],
                ['Outremont', 'Outremont', 45.5170, -73.6080],
                ['Pierrefonds-Roxboro', 'Pierrefonds-Roxboro', 45.4900, -73.8200],
                ['Rivière-des-Prairies–Pointe-aux-Trembles', 'Riviere-des-Prairies–Pointe-aux-Trembles', 45.6500, -73.5200],
                ['Rosemont–La Petite-Patrie', 'Rosemont–La Petite-Patrie', 45.5500, -73.5830],
                ['Saint-Laurent', 'Saint-Laurent', 45.5000, -73.6700],
                ['Saint-Léonard', 'Saint-Leonard', 45.5900, -73.5950],
                ['Verdun', 'Verdun', 45.4590, -73.5680],
                ['Villeray–Saint-Michel–Parc-Extension', 'Villeray–Saint-Michel–Parc-Extension', 45.5500, -73.6170],
                ['Ville-Marie', 'Ville-Marie', 45.5050, -73.5650],
            ],
            'Québec' => [
                ['La Cité-Limoilou', 'La Cite-Limoilou', 46.8167, -71.2167],
                ['Beauport', 'Beauport', 46.8667, -71.1833],
                ['Charlesbourg', 'Charlesbourg', 46.8667, -71.2667],
                ['Sainte-Foy–Sillery–Cap-Rouge', 'Sainte-Foy–Sillery–Cap-Rouge', 46.7833, -71.2833],
                ['Les Rivières', 'Les Rivieres', 46.8000, -71.2833],
                ['La Haute-Saint-Charles', 'La Haute-Saint-Charles', 46.8833, -71.3167],
            ],
            'Laval' => [
                ['Chomedey', 'Chomedey', 45.5600, -73.7400],
                ['Fabreville', 'Fabreville', 45.5800, -73.7900],
                ['Sainte-Rose', 'Sainte-Rose', 45.6000, -73.7900],
                ['Vimont', 'Vimont', 45.6000, -73.7300],
                ['Duvernay', 'Duvernay', 45.6100, -73.6800],
                ['Pont-Viau', 'Pont-Viau', 45.5600, -73.6900],
                ['Laval-des-Rapides', 'Laval-des-Rapides', 45.5600, -73.7000],
                ['Saint-Vincent-de-Paul', 'Saint-Vincent-de-Paul', 45.6100, -73.6600],
                ['Auteuil', 'Auteuil', 45.5900, -73.7200],
                ['Val-des-Arbres', 'Val-des-Arbres', 45.5700, -73.7600],
                ['Saint-François', 'Saint-Francois', 45.5700, -73.6800],
                ['Saint-Martin', 'Saint-Martin', 45.5900, -73.7000],
            ],
            'Longueuil' => [
                ['Vieux-Longueuil', 'Vieux-Longueuil', 45.5310, -73.5180],
                ['Greenfield Park', 'Greenfield Park', 45.5000, -73.4800],
                ['Saint-Hubert', 'Saint-Hubert', 45.5000, -73.4500],
                ['Le Moyne', 'Le Moyne', 45.5100, -73.5000],
            ],
            'Gatineau' => [
                ['Hull', 'Hull', 45.4350, -75.7200],
                ['Aylmer', 'Aylmer', 45.4000, -75.8500],
                ['Gatineau (secteur)', 'Gatineau (sector)', 45.4800, -75.6500],
                ['Buckingham', 'Buckingham', 45.5850, -75.4200],
                ['Masson-Angers', 'Masson-Angers', 45.5500, -75.4300],
            ],
            'Sherbrooke' => [
                ['Jacques-Cartier', 'Jacques-Cartier', 45.4100, -71.9100],
                ['Fleurimont', 'Fleurimont', 45.4200, -71.8700],
                ['Lennoxville', 'Lennoxville', 45.3700, -71.8600],
                ['Mont-Bellevue', 'Mont-Bellevue', 45.3900, -71.9200],
                ['Rock Forest–Saint-Élie–Deauville', 'Rock Forest–Saint-Elie–Deauville', 45.3700, -71.9900],
                ['Brompton', 'Brompton', 45.4100, -71.9400],
            ],
            'Saguenay' => [
                ['Chicoutimi', 'Chicoutimi', 48.4300, -71.0700],
                ['Jonquière', 'Jonquiere', 48.4200, -71.2500],
                ['La Baie', 'La Baie', 48.3300, -70.8800],
            ],
            'Lévis' => [
                ['Desjardins', 'Desjardins', 46.8000, -71.1500],
                ['Les Chutes-de-la-Chaudière', 'Les Chutes-de-la-Chaudiere', 46.7500, -71.2000],
            ],
            'Terrebonne' => [
                ['Lachenaie', 'Lachenaie', 45.7200, -73.5500],
                ['La Plaine', 'La Plaine', 45.7500, -73.6500],
                ['Terrebonne (centre)', 'Terrebonne (downtown)', 45.7000, -73.6333],
            ],
            'Toronto' => [
                ['Downtown', 'Downtown', 43.6530, -79.3830],
                ['Yorkville', 'Yorkville', 43.6710, -79.3930],
                ['Kensington Market', 'Kensington Market', 43.6550, -79.4010],
                ['The Annex', 'The Annex', 43.6700, -79.4020],
                ['Leslieville', 'Leslieville', 43.6630, -79.3370],
                ['Riverdale', 'Riverdale', 43.6700, -79.3500],
                ['Parkdale', 'Parkdale', 43.6390, -79.4370],
                ['High Park', 'High Park', 43.6460, -79.4630],
                ['Liberty Village', 'Liberty Village', 43.6380, -79.4190],
                ['The Beaches', 'The Beaches', 43.6700, -79.2970],
                ['North York', 'North York', 43.7610, -79.4110],
                ['Scarborough', 'Scarborough', 43.7730, -79.2580],
                ['Etobicoke', 'Etobicoke', 43.6200, -79.5300],
                ['East York', 'East York', 43.6900, -79.3400],
                ['Little Italy', 'Little Italy', 43.6550, -79.4140],
                ['Chinatown', 'Chinatown', 43.6520, -79.4000],
                ['Distillery District', 'Distillery District', 43.6500, -79.3590],
                ['St. Lawrence', 'St. Lawrence', 43.6480, -79.3710],
                ['Greektown', 'Greektown', 43.6760, -79.3470],
                ['Corktown', 'Corktown', 43.6570, -79.3700],
            ],
            'Ottawa' => [
                ['Centretown', 'Centretown', 45.4150, -75.7000],
                ['ByWard Market', 'ByWard Market', 45.4280, -75.6920],
                ['The Glebe', 'The Glebe', 45.4050, -75.6900],
                ['Westboro', 'Westboro', 45.3950, -75.7500],
                ['Hintonburg', 'Hintonburg', 45.4050, -75.7200],
                ['Kanata', 'Kanata', 45.3000, -75.9000],
                ['Nepean', 'Nepean', 45.3400, -75.7500],
                ['Orléans', 'Orleans', 45.4700, -75.5200],
                ['Barrhaven', 'Barrhaven', 45.2700, -75.7500],
                ['Vanier', 'Vanier', 45.4400, -75.6600],
                ['Sandy Hill', 'Sandy Hill', 45.4250, -75.6800],
                ['Alta Vista', 'Alta Vista', 45.3800, -75.6500],
            ],
            'Vancouver' => [
                ['Downtown', 'Downtown', 49.2820, -123.1200],
                ['Gastown', 'Gastown', 49.2840, -123.1040],
                ['Yaletown', 'Yaletown', 49.2760, -123.1200],
                ['Chinatown', 'Chinatown', 49.2800, -123.1000],
                ['Strathcona', 'Strathcona', 49.2760, -123.0900],
                ['Kitsilano', 'Kitsilano', 49.2680, -123.1600],
                ['Point Grey', 'Point Grey', 49.2600, -123.2000],
                ['Mount Pleasant', 'Mount Pleasant', 49.2600, -123.1000],
                ['Commercial Drive', 'Commercial Drive', 49.2700, -123.0700],
                ['East Vancouver', 'East Vancouver', 49.2700, -123.0600],
                ['Kerrisdale', 'Kerrisdale', 49.2300, -123.1600],
                ['Dunbar', 'Dunbar', 49.2400, -123.1900],
                ['Shaughnessy', 'Shaughnessy', 49.2500, -123.1500],
                ['Fairview', 'Fairview', 49.2600, -123.1300],
                ['West End', 'West End', 49.2850, -123.1400],
                ['Coal Harbour', 'Coal Harbour', 49.2900, -123.1300],
            ],
            'Victoria' => [
                ['Downtown', 'Downtown', 48.4280, -123.3650],
                ['James Bay', 'James Bay', 48.4200, -123.3800],
                ['Fairfield', 'Fairfield', 48.4200, -123.3500],
                ['Fernwood', 'Fernwood', 48.4300, -123.3500],
                ['Oak Bay', 'Oak Bay', 48.4300, -123.3100],
                ['Esquimalt', 'Esquimalt', 48.4300, -123.4100],
                ['Saanich', 'Saanich', 48.4700, -123.3800],
                ['Langford', 'Langford', 48.4500, -123.5000],
            ],
            'Calgary' => [
                ['Downtown', 'Downtown', 51.0450, -114.0710],
                ['Beltline', 'Beltline', 51.0400, -114.0750],
                ['Kensington', 'Kensington', 51.0550, -114.0900],
                ['Mission', 'Mission', 51.0300, -114.0700],
                ['Inglewood', 'Inglewood', 51.0300, -114.0400],
                ['Bridgeland', 'Bridgeland', 51.0550, -114.0500],
                ['Hillhurst', 'Hillhurst', 51.0550, -114.1000],
                ['Sunnyside', 'Sunnyside', 51.0600, -114.0900],
                ['Bowness', 'Bowness', 51.0700, -114.1800],
                ['Montgomery', 'Montgomery', 51.0700, -114.1500],
                ['Marda Loop', 'Marda Loop', 51.0200, -114.0900],
                ['Signal Hill', 'Signal Hill', 51.0100, -114.1200],
                ['Aspen Woods', 'Aspen Woods', 51.0200, -114.1800],
                ['McKenzie Towne', 'McKenzie Towne', 50.9500, -114.0300],
            ],
            'Edmonton' => [
                ['Downtown', 'Downtown', 53.5460, -113.4930],
                ['Oliver', 'Oliver', 53.5400, -113.5200],
                ['Garneau', 'Garneau', 53.5200, -113.5100],
                ['Strathcona', 'Strathcona', 53.5200, -113.5000],
                ['Glenora', 'Glenora', 53.5500, -113.5400],
                ['Westmount', 'Westmount', 53.5400, -113.5600],
                ['Mill Woods', 'Mill Woods', 53.4700, -113.4600],
                ['Castle Downs', 'Castle Downs', 53.6100, -113.5000],
                ['Clareview', 'Clareview', 53.6000, -113.4200],
            ],
            'Winnipeg' => [
                ['Downtown', 'Downtown', 49.8950, -97.1380],
                ['Osborne Village', 'Osborne Village', 49.8760, -97.1420],
                ['Wolseley', 'Wolseley', 49.8820, -97.1620],
                ['St. Boniface', 'St. Boniface', 49.8840, -97.1060],
                ['The Exchange', 'The Exchange', 49.8980, -97.1350],
                ['River Heights', 'River Heights', 49.8700, -97.1700],
                ['Fort Garry', 'Fort Garry', 49.8400, -97.1400],
                ['St. Vital', 'St. Vital', 49.8600, -97.1100],
                ['Transcona', 'Transcona', 49.9000, -97.0000],
                ['Charleswood', 'Charleswood', 49.8600, -97.2500],
            ],
            'Halifax' => [
                ['Downtown', 'Downtown', 44.6480, -63.5750],
                ['North End', 'North End', 44.6600, -63.5900],
                ['South End', 'South End', 44.6350, -63.5750],
                ['West End', 'West End', 44.6500, -63.6200],
                ['Dartmouth', 'Dartmouth', 44.6700, -63.5700],
                ['Clayton Park', 'Clayton Park', 44.6600, -63.6600],
                ['Bedford', 'Bedford', 44.7300, -63.6600],
                ['Sackville', 'Sackville', 44.7700, -63.6800],
            ],
            'Hamilton' => [
                ['Downtown', 'Downtown', 43.2550, -79.8710],
                ['Dundas', 'Dundas', 43.2650, -79.9530],
                ['Ancaster', 'Ancaster', 43.2180, -79.9870],
                ['Flamborough', 'Flamborough', 43.3300, -79.9700],
                ['Stoney Creek', 'Stoney Creek', 43.2160, -79.7600],
            ],
            'London' => [
                ['Downtown', 'Downtown', 42.9850, -81.2450],
                ['Old North', 'Old North', 43.0000, -81.2600],
                ['Wortley Village', 'Wortley Village', 42.9700, -81.2500],
                ['Byron', 'Byron', 42.9600, -81.3200],
                ['Masonville', 'Masonville', 43.0200, -81.2800],
            ],
            'Kitchener' => [
                ['Downtown', 'Downtown', 43.4510, -80.4920],
                ['Victoria Park', 'Victoria Park', 43.4490, -80.4860],
                ['Forest Heights', 'Forest Heights', 43.4400, -80.5200],
                ['Doon', 'Doon', 43.3900, -80.5100],
            ],
            'Kingston' => [
                ['Downtown', 'Downtown', 44.2310, -76.4860],
                ['Sydenham', 'Sydenham', 44.2400, -76.5400],
                ['Kingston East', 'Kingston East', 44.2500, -76.4500],
            ],
        ];

        foreach ($quartiers as $nomVille => $liste) {
            $ville = $villeParNom[$nomVille] ?? null;

            if ($ville === null) {
                continue;
            }

            foreach ($liste as [$nomFr, $nomEn, $latitude, $longitude]) {
                Quartier::updateOrCreate(
                    ['id_ville' => $ville->id_ville, 'nom_fr' => $nomFr],
                    [
                        'nom_en' => $nomEn,
                        'centroid_lat' => $latitude,
                        'centroid_lng' => $longitude,
                        'geohash' => Geohash::encode($latitude, $longitude, 7),
                        'actif' => true,
                    ],
                );
            }
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\AbsenceTime;
use App\Entity\AdopterProfile;
use App\Entity\Advertiser;
use App\Entity\AdvertiserStatus;
use App\Entity\Animal;
use App\Entity\AnimalPhoto;
use App\Entity\DogCategory;
use App\Entity\EnergyLevel;
use App\Entity\HousingType;
use App\Entity\Identification;
use App\Entity\LookingFor;
use App\Entity\OutdoorSpace;
use App\Entity\Pet;
use App\Entity\Sex;
use App\Entity\Size;
use App\Entity\Species;
use App\Entity\User;
use App\Entity\UserRole;
use App\Service\PhotoStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\When;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Fills an empty database with fictional shelters and animals (make load-demo).
 *
 * Does not exist in production: the password is public.
 */
#[When(env: 'dev')]
#[AsCommand(name: 'app:load-demo', description: 'Fill an empty database with the demo data')]
final class LoadDemoCommand
{
    private const PASSWORD = 'animatch-demo';

    /** @var list<User|Animal|AdopterProfile> */
    private array $toValidate = [];

    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly ValidatorInterface $validator,
        private readonly EntityManagerInterface $entityManager,
        private readonly PhotoStorage $photoStorage,
        #[Autowire('%kernel.project_dir%/demo/photos')]
        private readonly string $photosDirectory,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $this->createUser('admin@animatch.test', UserRole::Admin);
        $this->createAdopter();

        $this->createLyonAnimals($this->createLyonShelter());
        $this->createGrenobleAnimals($this->createGrenobleShelter());
        $this->createPendingShelter();
        $this->createRejectedShelter();

        // Same rules as the API. Also fails if the demo data is already there
        foreach ($this->toValidate as $entity) {
            $violations = $this->validator->validate($entity);
            foreach ($violations as $violation) {
                $label = match (true) {
                    $entity instanceof User => $entity->getEmail(),
                    $entity instanceof Animal => $entity->name,
                    default => $entity->firstName,
                };
                $io->error("$label, {$violation->getPropertyPath()}: {$violation->getMessage()}");
            }
            if (count($violations) > 0) {
                return Command::FAILURE;
            }
        }

        // After the checks: files are written right away, unlike the database
        $this->addPhotos();

        $this->entityManager->flush(); // everything is saved together, or nothing

        $io->success('Demo data loaded. Password of every account: '.self::PASSWORD);

        return Command::SUCCESS;
    }

    // One photo per animal, handled like one sent by a shelter
    private function addPhotos(): void
    {
        foreach ($this->toValidate as $entity) {
            if ($entity instanceof Animal) {
                // "Félix" -> felix.jpg
                $file = strtolower(strtr($entity->name, ['é' => 'e'])).'.jpg';
                $photoName = $this->photoStorage->save("{$this->photosDirectory}/$file");
                $this->entityManager->persist(new AnimalPhoto($entity, $photoName));
            }
        }
    }

    // Rejected by some animals (cat at home, no garden), accepted by others
    private function createAdopter(): void
    {
        $profile = new AdopterProfile($this->createUser('adoptant@animatch.test', UserRole::Adopter));
        $profile->firstName = 'Camille';
        $profile->adult = true;
        $profile->lookingFor = LookingFor::Both;
        $profile->housing = HousingType::Apartment;
        $profile->outdoor = OutdoorSpace::Balcony;
        $profile->hasChildren = false;
        $profile->pets = [Pet::Cat];
        $profile->dailyAbsence = AbsenceTime::From4To6Hours;
        // 50 km: close to the shelter in Lyon, too far from the one in Grenoble
        $profile->city = 'Villeurbanne';
        $profile->setLatitude(45.77)->setLongitude(4.88);
        $profile->searchRadius = 50;
        // No experience and no photo: the profile is 70% complete
        $profile->introduction = 'Je vis avec Pixel, un chat de 5 ans très sociable. Je travaille souvent à la maison et je cherche un compagnon calme.';

        $this->entityManager->persist($profile);
        $this->toValidate[] = $profile;
    }

    private function createLyonShelter(): Advertiser
    {
        return $this->createShelter('lyon@animatch.test', AdvertiserStatus::Validated)
            ->setName('Refuge des Deux Rives')
            ->setLegalId('00000000000001')
            ->setStreet('1 rue de la Démo')
            ->setPostalCode('69007')
            ->setCity('Lyon')
            ->setLocation(45.7310, 4.8370)
            ->setPhone('0465710001')
            ->setDescription('Refuge associatif fictif, tenu par une trentaine de bénévoles.');
    }

    private function createGrenobleShelter(): Advertiser
    {
        return $this->createShelter('grenoble@animatch.test', AdvertiserStatus::Validated)
            ->setName('Les Pattes du Vercors')
            ->setLegalId('W000000002')
            ->setStreet('2 rue de la Démo')
            ->setPostalCode('38100')
            ->setCity('Grenoble')
            ->setLocation(45.1670, 5.7230)
            ->setPhone('0465710002')
            ->setDescription("Petite association fictive, qui place ses animaux en famille d'accueil.");
    }

    private function createPendingShelter(): void
    {
        $this->createShelter('attente@animatch.test', AdvertiserStatus::Pending)
            ->setName('Le Refuge du Pilat')
            ->setLegalId('00000000000003')
            ->setStreet('3 rue de la Démo')
            ->setPostalCode('42000')
            ->setCity('Saint-Étienne')
            ->setLocation(45.4400, 4.3870)
            ->setPhone('0465710003');
    }

    private function createRejectedShelter(): void
    {
        $this->createShelter('refuse@animatch.test', AdvertiserStatus::Rejected)
            ->setName('Les Amis du Lac')
            ->setLegalId('00000000000004')
            ->setStreet('4 rue de la Démo')
            ->setPostalCode('74000')
            ->setCity('Annecy')
            ->setLocation(45.8990, 6.1290)
            ->setPhone('0465710004')
            ->setRejectionReason('Le numéro SIRET est introuvable. Pouvez-vous le vérifier ?');
    }

    private function createLyonAnimals(Advertiser $shelter): void
    {
        // Strict criteria: a garden, and no other cat
        $moka = $this->createCat($shelter, 'Moka', Sex::Female, '-2 years', 'Européen écaille de tortue');
        $moka->description = 'Moka passe ses journées à observer les oiseaux. Vive et indépendante, elle a besoin de sortir et préfère être le seul chat de la maison.';
        $moka->goodWithCats = false;
        $moka->goodWithChildren = true;
        $moka->requiredOutdoor = OutdoorSpace::Garden;
        $moka->rejectCats = true;

        $felix = $this->createCat($shelter, 'Félix', Sex::Male, '-11 years', 'Européen noir et blanc');
        $felix->description = "Félix est un papi tranquille, arrivé après le décès de sa maîtresse. Un canapé, une main pour le caresser, et il ronronne toute l'après-midi.";
        $felix->birthDateApproximate = true;
        $felix->goodWithCats = true;
        $felix->goodWithDogs = false;
        $felix->specialNeeds = 'Croquettes spéciales pour les reins. Vie en intérieur.';
        $felix->adoptionFee = 60;
        $felix->rejectDogs = true;

        // Too young to be sterilized
        $noisette = $this->createCat($shelter, 'Noisette', Sex::Female, '-4 months', 'Européen tigré');
        $noisette->description = "Trouvée dans un jardin avec ses frères, Noisette a grandi au biberon. Joueuse et curieuse, elle s'endort dès qu'on la prend dans les bras.";
        $noisette->birthDateApproximate = true;
        $noisette->sterilized = false;
        $noisette->goodWithCats = true;
        $noisette->goodWithChildren = true;

        $rio = $this->createDog($shelter, 'Rio', Sex::Male, '-3 years', 'Croisé border collie', Size::Medium, EnergyLevel::High);
        $rio->description = "Rio apprend vite et ne tient pas en place. Il s'épanouira avec une famille sportive, prête à lui proposer de longues balades et des jeux de réflexion.";
        $rio->goodWithDogs = true;
        $rio->goodWithCats = false;
        $rio->houseTrained = true;
        $rio->goodRecall = true;
        $rio->walksOnLeash = true;
        $rio->canStayAlone = false;
        $rio->requiredOutdoor = OutdoorSpace::Garden;
        $rio->rejectCats = true;
        $rio->maxAbsence = AbsenceTime::Under4Hours;

        // Second category: the page shows the legal notice
        $nala = $this->createDog($shelter, 'Nala', Sex::Female, '-5 years', 'Rottweiler', Size::Large, EnergyLevel::Medium);
        $nala->description = 'Nala est une grande sensible, très proche des humains. Elle connaît les ordres de base et marche bien en laisse. Un premier contact au refuge est indispensable.';
        $nala->dogCategory = DogCategory::Second;
        $nala->goodWithDogs = false;
        $nala->goodWithChildren = false;
        $nala->houseTrained = true;
        $nala->walksOnLeash = true;
        $nala->canStayAlone = true;
        $nala->requiredHousing = HousingType::House;
        $nala->rejectChildren = true;
        $nala->rejectDogs = true;

        $pepito = $this->createDog($shelter, 'Pépito', Sex::Male, '-8 years', 'Croisé chihuahua', Size::Small, EnergyLevel::Low);
        $pepito->description = "Petit gabarit, grand caractère. Pépito suit son humain partout et se contente de courtes promenades. L'appartement lui convient très bien.";
        $pepito->goodWithCats = true;
        $pepito->houseTrained = true;
        $pepito->walksOnLeash = true;
        $pepito->maxAbsence = AbsenceTime::From4To6Hours;

        // Just arrived: almost everything is still unknown
        $lucky = $this->createDog($shelter, 'Lucky', Sex::Male, '-1 year', 'Croisé berger', Size::Large, EnergyLevel::High);
        $lucky->description = 'Lucky vient d\'arriver au refuge. Encore un peu craintif, il découvre les caresses et progresse chaque jour. Nous apprenons à le connaître.';
        $lucky->birthDateApproximate = true;
        $lucky->sterilized = false;
    }

    private function createGrenobleAnimals(Advertiser $shelter): void
    {
        $oslo = $this->createCat($shelter, 'Oslo', Sex::Male, '-4 years', 'Croisé norvégien');
        $oslo->description = 'Avec son épaisse fourrure et son calme à toute épreuve, Oslo séduit tout le monde. Il partage déjà son quotidien avec un chien et deux enfants.';
        $oslo->goodWithCats = true;
        $oslo->goodWithDogs = true;
        $oslo->goodWithChildren = true;
        $oslo->fosterCare = "En famille d'accueil vers Voiron";
        $oslo->requiredOutdoor = OutdoorSpace::Balcony;

        $plume = $this->createCat($shelter, 'Plume', Sex::Female, '-6 years', 'Européen blanc');
        $plume->description = "Plume est sourde, ce qui ne l'empêche pas d'être très bavarde. Elle cherche un foyer calme, sans accès à la rue.";
        $plume->specialNeeds = 'Sourde : vie en intérieur uniquement.';
        $plume->goodWithDogs = false;
        $plume->goodWithChildren = false;
        $plume->rejectChildren = true;
        $plume->rejectDogs = true;

        $gribouille = $this->createCat($shelter, 'Gribouille', Sex::Male, '-18 months', 'Européen roux');
        $gribouille->description = "Gribouille ouvre les placards, vole les chaussettes et se fait toujours pardonner. Il s'entend avec les autres chats et adore jouer.";
        $gribouille->goodWithCats = true;
        $gribouille->goodWithChildren = true;
        $gribouille->fosterCare = "En famille d'accueil à Grenoble";

        $salsa = $this->createDog($shelter, 'Salsa', Sex::Female, '-6 years', 'Croisé labrador', Size::Large, EnergyLevel::Medium);
        $salsa->description = "Salsa aime l'eau, les enfants et les siestes au soleil. Douce et patiente, elle conviendra très bien à une première adoption.";
        $salsa->goodWithCats = true;
        $salsa->goodWithDogs = true;
        $salsa->goodWithChildren = true;
        $salsa->houseTrained = true;
        $salsa->goodRecall = true;
        $salsa->walksOnLeash = true;
        $salsa->canStayAlone = true;
        $salsa->fosterCare = "En famille d'accueil vers Vizille";
        $salsa->maxAbsence = AbsenceTime::From6To8Hours;

        $biscotte = $this->createDog($shelter, 'Biscotte', Sex::Female, '-7 months', 'Croisé épagneul', Size::Medium, EnergyLevel::High);
        $biscotte->description = 'Biscotte est une jeune chienne pleine de vie. La propreté est en bonne voie, le rappel reste à travailler : il lui faut une famille présente et patiente.';
        $biscotte->sterilized = false;
        $biscotte->goodWithDogs = true;
        $biscotte->goodWithChildren = true;
        $biscotte->houseTrained = false;
        $biscotte->goodRecall = false;
        $biscotte->canStayAlone = false;
        $biscotte->maxAbsence = AbsenceTime::Under4Hours;
    }

    private function createCat(Advertiser $shelter, string $name, Sex $sex, string $born, string $breed): Animal
    {
        $cat = $this->createAnimal($shelter, $name, $sex, $born, $breed);
        $cat->species = Species::Cat;
        $cat->adoptionFee = 150;

        return $cat;
    }

    private function createDog(Advertiser $shelter, string $name, Sex $sex, string $born, string $breed, Size $size, EnergyLevel $energyLevel): Animal
    {
        $dog = $this->createAnimal($shelter, $name, $sex, $born, $breed);
        $dog->species = Species::Dog;
        $dog->adoptionFee = 250;
        $dog->size = $size;
        $dog->energyLevel = $energyLevel;
        $dog->dogCategory = DogCategory::None;

        return $dog;
    }

    private function createAnimal(Advertiser $shelter, string $name, Sex $sex, string $born, string $breed): Animal
    {
        $animal = new Animal();
        $animal->setAdvertiser($shelter);
        $animal->name = $name;
        $animal->sex = $sex;
        $animal->birthDate = new \DateTimeImmutable($born); // relative: the age stays the same
        $animal->breed = $breed;
        $animal->sterilized = true;
        $animal->vaccinated = true;
        $animal->identification = Identification::Chip;

        $this->entityManager->persist($animal);
        $this->toValidate[] = $animal;

        return $animal;
    }

    private function createShelter(string $email, AdvertiserStatus $status): Advertiser
    {
        $shelter = new Advertiser();
        $shelter->setUser($this->createUser($email, UserRole::Shelter));
        $shelter->setStatus($status);
        $this->entityManager->persist($shelter);

        return $shelter;
    }

    private function createUser(string $email, UserRole $role): User
    {
        $user = new User();
        $user->setEmail($email);
        $user->setRole($role);
        $user->setEmailVerified(true);
        $user->setPassword($this->passwordHasher->hashPassword($user, self::PASSWORD));

        $this->entityManager->persist($user);
        $this->toValidate[] = $user;

        return $user;
    }
}

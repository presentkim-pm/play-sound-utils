<?php

declare(strict_types=1);

namespace kim\present\utils\playsound\tests;

use pocketmine\lang\Translatable;
use pocketmine\network\mcpe\NetworkSession;
use pocketmine\permission\Permission;
use pocketmine\player\Player;
use pocketmine\world\Position;

/**
 * A Player created without running the heavy constructor, and without its destructor, backed by fixed values.
 * Mock objects cannot be used because Player::__destruct() fails on a player that was never constructed.
 */
final class FakePlayer extends Player{

    private ?NetworkSession $fakeSession = null;
    private ?Position $fakePosition = null;
    private bool $fakeConnected = true;
    private string $fakeName = "Steve";
    private string $fakeLocale = "en_US";

    /** @var list<string> messages received through sendMessage() */
    public array $messages = [];

    public static function create(
        NetworkSession $session,
        Position $position,
        bool $connected = true,
        string $name = "Steve",
        string $locale = "en_US"
    ) : self{
        $player = (new \ReflectionClass(self::class))->newInstanceWithoutConstructor();
        $player->fakeSession = $session;
        $player->fakePosition = $position;
        $player->fakeConnected = $connected;
        $player->fakeName = $name;
        $player->fakeLocale = $locale;
        return $player;
    }

    public function __destruct(){}

    public function isConnected() : bool{
        return $this->fakeConnected;
    }

    public function getNetworkSession() : NetworkSession{
        return $this->fakeSession ?? throw new \LogicException("No session");
    }

    public function getPosition() : Position{
        return $this->fakePosition ?? throw new \LogicException("No position");
    }

    public function getName() : string{
        return $this->fakeName;
    }

    public function hasPermission(Permission|string $name) : bool{
        return true;
    }

    public function sendMessage(Translatable|string $message) : void{
        $this->messages[] = $message instanceof Translatable ? $message->getText() : $message;
    }

    public function getLocale() : string{
        return $this->fakeLocale;
    }
}

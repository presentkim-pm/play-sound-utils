<?php

declare(strict_types=1);

namespace kim\present\utils\playsound\tests;

use kim\present\utils\playsound\FeedbackPreferences;
use kim\present\utils\playsound\FeedbackSoundCommand;
use kim\present\utils\playsound\FeedbackSounds;
use kim\present\utils\playsound\FeedbackStorage;
use kim\present\utils\playsound\FirstUseHints;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\PlaySoundPacket;
use pocketmine\world\Position;

#[CoversClass(FeedbackPreferences::class)]
#[CoversClass(FeedbackStorage::class)]
#[CoversClass(FirstUseHints::class)]
#[CoversClass(FeedbackSoundCommand::class)]
final class FeedbackPreferencesTest extends TestCase{

    private string $path;

    /** @var \ArrayObject<int, PlaySoundPacket> */
    private \ArrayObject $received;

    protected function setUp() : void{
        $this->path = sys_get_temp_dir() . "/feedback-" . uniqid() . ".json";
        FeedbackStorage::setPath($this->path);
        $this->received = new \ArrayObject();
    }

    protected function tearDown() : void{
        FeedbackStorage::setPath(null);
        $files = glob($this->path . "*");
        if($files !== false){
            foreach($files as $file){
                unlink($file);
            }
        }
    }

    private function player(string $name = "Steve", string $locale = "en_US") : FakePlayer{
        $received = $this->received;
        $session = self::createStub(NetworkSession::class);
        $session->method("sendDataPacket")->willReturnCallback(static function($packet) use ($received) : bool{
            $received[] = $packet;
            return true;
        });
        return FakePlayer::create($session, new Position(0, 0, 0, null), true, $name, $locale);
    }

    public function testDefaults() : void{
        $player = $this->player();
        self::assertTrue(FeedbackPreferences::isEnabled($player));
        self::assertSame(1.0, FeedbackPreferences::getVolume($player));
        self::assertFileDoesNotExist($this->path);
    }

    public function testSettingsPersistAcrossReload() : void{
        $player = $this->player();
        FeedbackPreferences::setEnabled($player, false);
        FeedbackPreferences::setVolume($player, 0.25);

        // A server restart (or a fresh copy of the library) starts with an empty cache
        FeedbackStorage::setPath($this->path);
        self::assertFalse(FeedbackPreferences::isEnabled($this->player("STEVE")));
        self::assertSame(0.25, FeedbackPreferences::getVolume($player));
        self::assertTrue(FeedbackPreferences::isEnabled($this->player("Alex")));
    }

    public function testChangeFromAnotherCopyIsVisibleAtOnce() : void{
        $player = $this->player();
        self::assertTrue(FeedbackPreferences::isEnabled($player));

        // Another shaded copy replaces the file with a change of the same size
        $other = $this->path . ".other";
        file_put_contents($other, str_replace("true", "false", "{\"version\":1,\"players\":{\"steve\":{\"enabled\":true,\"volume\":0.5,\"hints\":[]}}}"));
        rename($other, $this->path);

        self::assertFalse(FeedbackPreferences::isEnabled($player));
        self::assertSame(0.5, FeedbackPreferences::getVolume($player));
    }

    public function testCorruptFileIsTreatedAsEmpty() : void{
        file_put_contents($this->path, "{not json");
        self::assertTrue(FeedbackPreferences::isEnabled($this->player()));
        FeedbackPreferences::setVolume($this->player(), 0.5);
        self::assertSame(0.5, FeedbackPreferences::getVolume($this->player()));
    }

    public function testInvalidVolumeIsRejected() : void{
        $this->expectException(\InvalidArgumentException::class);
        FeedbackPreferences::setVolume($this->player(), 1.5);
    }

    public function testDefaultSettingsLeaveNoRecord() : void{
        $player = $this->player();
        FeedbackPreferences::setEnabled($player, false);
        FeedbackPreferences::setEnabled($player, true);
        $decoded = json_decode((string) file_get_contents($this->path), true, 8, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        self::assertSame([], $decoded["players"]);
    }

    public function testFeedbackSoundsFollowPreferences() : void{
        $player = $this->player();

        FeedbackSounds::success()->send($player);
        self::assertCount(1, $this->received);
        self::assertSame(0.8, $this->received[0]?->volume);

        FeedbackPreferences::setVolume($player, 0.5);
        FeedbackSounds::success()->send($player);
        self::assertCount(2, $this->received);
        self::assertEqualsWithDelta(0.4, $this->received[1]?->volume, 0.0001);

        FeedbackPreferences::setEnabled($player, false);
        FeedbackSounds::success()->send($player);
        self::assertCount(2, $this->received);

        FeedbackSounds::success()->setRespectFeedbackPreferences(false)->send($player);
        self::assertCount(3, $this->received);
    }

    public function testFirstUseHints() : void{
        $player = $this->player();
        self::assertTrue(FirstUseHints::once($player, "plugin.tip"));
        self::assertFalse(FirstUseHints::once($player, "plugin.tip"));
        self::assertTrue(FirstUseHints::once($player, "plugin.other"));

        FeedbackStorage::setPath($this->path);
        self::assertFalse(FirstUseHints::once($player, "plugin.tip"));
        self::assertTrue(FirstUseHints::once($this->player("Alex"), "plugin.tip"));
    }

    public function testFirstUseHintsRejectsEmptyKey() : void{
        $this->expectException(\InvalidArgumentException::class);
        FirstUseHints::once($this->player(), "");
    }

    public function testCommand() : void{
        $command = new FeedbackSoundCommand();
        $player = $this->player();

        $command->execute($player, "feedbacksound", []);
        self::assertStringContainsString("Feedback sounds: on (volume 100%)", $player->messages[0]);

        $command->execute($player, "feedbacksound", ["off"]);
        self::assertFalse(FeedbackPreferences::isEnabled($player));
        self::assertCount(1, $this->received, "the off sound is played before it is turned off");

        $command->execute($player, "feedbacksound", ["on"]);
        self::assertTrue(FeedbackPreferences::isEnabled($player));
        self::assertCount(2, $this->received);

        $command->execute($player, "feedbacksound", ["volume", "0.5"]);
        self::assertSame(0.5, FeedbackPreferences::getVolume($player));

        $command->execute($player, "feedbacksound", ["volume", "2"]);
        $command->execute($player, "feedbacksound", ["volume"]);
        self::assertSame(0.5, FeedbackPreferences::getVolume($player));
        self::assertStringContainsString("Enter a volume", $player->messages[4]);
    }

    public function testCommandInKorean() : void{
        $player = $this->player("Steve", "ko_KR");
        (new FeedbackSoundCommand())->execute($player, "feedbacksound", []);
        self::assertStringContainsString("피드백 소리: 켜짐 (음량 100%)", $player->messages[0]);

        $player = $this->player("Alex", "kor");
        (new FeedbackSoundCommand())->execute($player, "feedbacksound", ["off"]);
        self::assertSame("피드백 소리를 껐습니다.", $player->messages[0]);
    }
}

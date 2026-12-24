<?php
declare(strict_types=1);
/**
 * Complete List Guidelines (EN).
 *
 * @var string $listName
 * @var string $submitRecordUrl
 * @var string $submitLevelUrl
 * @var string $pendingUrl
 * @var string $upcomingUrl
 * @var string $modsSheetUrl
 * @var string $braceSvg
 * @var array<int, array{label: string, full: float, list_pct: ?float}> $scoringTable
 */

$top30Points = [
    1 => 1000, 2 => 960, 3 => 920, 4 => 880, 5 => 840, 6 => 800, 7 => 760, 8 => 720, 9 => 660, 10 => 600,
    11 => 580, 12 => 560, 13 => 540, 14 => 520, 15 => 500, 16 => 480, 17 => 460, 18 => 440, 19 => 420, 20 => 400,
    21 => 396, 22 => 392, 23 => 388, 24 => 384, 25 => 380, 26 => 376, 27 => 372, 28 => 368, 29 => 364, 30 => 360,
];

$mid151to250 = [
    ['{151...160}', '4.6', '{201...210}', '2.6'],
    ['{161...170}', '4.2', '{211...220}', '2.2'],
    ['{171...180}', '3.8', '{221...230}', '1.8'],
    ['{181...190}', '3.4', '{231...240}', '1.4'],
    ['{191...200}', '3', '{241...250}', '1'],
];
?>

<!-- 1. Introduction -->
<section class="dll-card dll-guide-section dll-guide-prose" id="introduction">
    <h2 class="dll-guide-section-head"><?= icon('book', 22) ?><span><?= e($listName) ?> Guidelines</span></h2>

    <p>
        The following text contains information about <strong>the guidelines</strong> that explain how
        <?= e($listName) ?> (hereinafter referred to as &ldquo;the list&rdquo;) works in <strong>terms of accepting records</strong>,
        recognizing <em>permitted</em> and <em>prohibited</em> software, <strong>assigning levels</strong>,
        <strong>creating player profiles</strong>, and establishing
        <em><strong>the duties and areas of responsibility</strong></em> of the list staff.
    </p>
    <p>
        These rules <strong>are subject to change</strong>, which will be announced in notifications on the website and on
        the list's official social media accounts. Players should stay up to date with any changes to avoid unexpected problems.
    </p>
    <p>
        If you have any questions about the rules, please feel free to contact the list staff.
        <strong>All suggestions for amendments</strong> will be considered, and if they <strong>are fair</strong>,
        they will be accepted with the next update of the guidelines.
    </p>
</section>

<!-- 2. Acceptance of Records -->
<section class="dll-card dll-guide-section dll-guide-prose" id="records">
    <h2 class="dll-guide-section-head"><?= icon('check', 22) ?><span>Acceptance of records</span></h2>

    <div id="records-overview">
        <p>
            This section of the guidelines contains information about <strong>the procedure for accepting records</strong>
            sent via the <a href="<?= e($submitRecordUrl) ?>">&ldquo;Submit a record&rdquo;</a> page and everything related to them,
            including <strong>requirements for proof of legitimacy</strong>, <strong>tolerance and leniency policies</strong>,
            as well as <strong>the concept of cheating and the penalty system</strong>.
        </p>
        <p>
            As a rule, the records that <strong>are first in queue</strong> are checked <strong>first</strong>,
            but there are exceptions, so <em>if another player's later record was accepted earlier</em>,
            it should not be assumed that your record was deleted or lost — it will be checked in order of queue.
        </p>
        <p>
            When a record <em>is rejected</em> or <em>accepted</em>, the player receives <strong>a notification on the website</strong>
            containing a comment from the staff member who checked it, with the reason for rejection or general recommendations
            for acceptance, if any. The status of all records is available <strong>in the player's profile</strong>.
        </p>
        <p>
            <strong>All other</strong> relevant information in this regard — <em>minimum acceptable progress</em> (in %),
            <em>level length</em>, and <em>the version of the game in which it was published/updated</em> — is determined
            specifically for each level and can be found <strong>on its page</strong>.
        </p>
    </div>

    <div class="dll-guide-subsection" id="records-proof">
        <h3>Requirements for proof of legitimacy</h3>
        <p>
            Before submitting a record, you must familiarize yourself with <strong>the list of mandatory proof of legitimacy</strong>,
            as well as <strong>the requirements for it</strong>, to ensure that the record you are submitting complies with them,
            otherwise it will <em>be immediately rejected</em>, even before the verification stage:
        </p>

        <h4>For all levels:</h4>
        <ol>
            <li>
                <strong>A video recording of the record attempt that:</strong>
                <ul>
                    <li><strong>meets or exceeds</strong> the preferred minimum quality &ndash; <strong>at least 480p 50 FPS</strong>;</li>
                    <li>may be recorded in vertical format, but the classic horizontal recording remains the recommended option;</li>
                    <li>is posted on <strong>a public video hosting site</strong> accessible to <em>people of all ages</em> (YouTube, Twitch, BiliBili, RuTube, Medal, and similar sites), where <strong>access via a link is allowed</strong>;</li>
                    <li>does not violate <strong>the rules</strong> of the video hosting service itself, as well as <strong>the laws of the country</strong> in which it is based;</li>
                    <li><strong>belongs to the account owner</strong> and is not satirical/humorous;</li>
                    <li>
                        <strong>may contain</strong> <em>editing elements</em> (cuts, blurring, etc.) designed to conceal the player's personal information or various types of prohibited symbols;
                        in this case, <strong>the player is obliged</strong> to upload <em>the original recording</em> with access via a link and attach it in <em>the notes field</em>
                        (<em>the unedited raw footage file</em> is also accepted, see point 4), while <strong>the list staff do not have the right</strong> to disclose any information that the player has decided not to show;
                    </li>
                </ul>
            </li>
            <li>
                <strong>The sound of clicks/taps that:</strong>
                <ul>
                    <li><strong>is clearly audible</strong> throughout the entire record attempt;</li>
                    <li>is recorded with a <strong>physical microphone</strong> (using Click Sounds and similar tools <em>is considered proof tampering</em> and <strong>may result in a ban!</strong>);</li>
                    <li>
                        <strong>can be</strong> <em>partially or completely cut</em> from the video recording of the record attempt, in which case <strong>the player is obliged</strong>
                        to upload <em>the original recording</em> at least with access via a link and attach it in <em>the notes field</em>
                        (<em>the unedited raw footage file</em> is also accepted, see point 4);
                    </li>
                </ul>
            </li>
            <li>
                <strong>If the completion was performed after July 5th, 2024, and any mod menu is used</strong>, be it Mega Hack, QOLMod, GDH, or another, then:
                <ul>
                    <li>display the cheat indicator (<strong>Indicate No Cheats</strong>) in the corner of the screen throughout the entire record attempt;</li>
                </ul>
                <div><span class="dll-guide-or">OR</span></div>
                <ul>
                    <li>display the cheat indicator on the victory screen (in this case, <strong>it becomes mandatory to reach it during the completion</strong>);</li>
                </ul>
            </li>
        </ol>

        <div class="dll-guide-callout is-warning">
            <div class="dll-guide-callout-title"><?= icon('flame', 17) ?><span>+ IN ADDITION, FOR LEVELS FROM THE TOP-300:</span></div>
            <ol start="4" style="margin-bottom: 0;">
                <li>
                    <strong>The unedited raw footage file, which:</strong>
                    <ul>
                        <li><strong>contains two (or more) audio tracks</strong> &ndash; one <em>with clicks/taps</em>, another <em>with system sounds</em>, the order does not matter (this requirement does not apply to mobile devices due to the technical impossibility of such recording);</li>
                        <li>uploaded to <strong>a cloud storage</strong> (Google/Yandex Drive, MediaFire, <strong>but not YouTube or any other public video hosting!</strong>), with access <em>open to anyone who has the link</em>;</li>
                        <li>preferably lasts <strong>3&ndash;7 minutes longer than the level</strong>; however, <em>if the file is too large</em>, <strong>the list staff can provide</strong> their own Google Drive account with an extended limit; just contact a list staff member;</li>
                        <li>for levels ranked from <strong>#151 to #300</strong>, the unedited raw footage file is required only if the completion was performed after January 21st, 2026.</li>
                    </ul>
                </li>
            </ol>
        </div>

        <p>
            It often happens that this evidence <strong>is insufficient</strong> for one reason or another, for example,
            <em>in cases of suspected cheating</em>, so there is <strong>a list of additional proof</strong>:
        </p>
        <ul>
            <li><strong>Frames per second (FPS) counter</strong> in the corner of the screen (available in the Steam overlay, vanilla version of the game, or mod menu used by the player);</li>
            <li><strong>Clicks per second (CPS) counter</strong> in the corner of the screen (available in free mod menus);</li>
            <li><strong>Real-time display</strong> in the corner of the screen (available in free mod menus or when playing in windowed mode);</li>
            <li><strong>Show Hitboxes on Death</strong> (available in free mod menus);</li>
            <li><strong>A handcam</strong> (a webcam pointed at the player's hand, usually superimposed on the video where it does not cover any indicators);</li>
            <li><strong>Input Overlay</strong> (an overlay displaying button presses, usually superimposed on the video where it does not cover any indicators, available in OBS and other recording programs);</li>
            <li><strong>The unedited raw footage file for levels not in the top-300</strong> (see above);</li>
            <li><strong>Stream with individual conditions</strong> set by the list staff member.</li>
        </ul>
        <p>
            <strong>The list staff have the right to request</strong> and/or <strong>require the provision of</strong> any of the above proof
            <strong>on an ongoing basis</strong>, if deemed necessary, so <em>it is recommended to always be prepared for this</em>.
            <strong>Refusal to provide additional proof</strong> usually results in the rejection of the record, and in rare cases,
            the player being banned for interfering with the operation of the website.
        </p>
    </div>

    <div class="dll-guide-subsection" id="records-tolerance">
        <h3>Tolerance and leniency policy</h3>
        <p>
            There are many different ways to record a record, third-party software for the game, and even some in-game conventions,
            but <strong>not all of them are recognized as acceptable</strong> for inclusion in the record list.
        </p>
        <p>
            <strong>The following list</strong> provides a clear distinction between <em>what is permitted</em> and <em>what is prohibited</em>,
            and in order to avoid unexpected problems, players are strongly advised to read it carefully and ensure that the record being submitted
            has been set <em>without the use of prohibited means</em>.
        </p>

        <h4>Section I. Acceptable recording options</h4>
        <ol>
            <li>
                <strong>Classic screen recording using software</strong> (OBS, Bandicam, NVIDIA ShadowPlay, Radeon ReLive, and similar) <strong>is the recommended option</strong> and is accepted for any level in the list.
                <ul>
                    <li>In this case, <strong>the unedited raw footage file</strong> is taken as <em>the complete recording</em>, from start to finish, as well as <em>an instant replay</em> — the main thing is that the entire record attempt must be recorded, with the exit to the main menu and at least 2&ndash;3 attempts before that (<em>although this is not mandatory</em>).</li>
                    <li>If the software used <strong>cannot save a file with more than one audio track</strong> and/or saves them only <em>as a separate file</em> (such as Radeon ReLive), then it <strong>will not be accepted</strong> as the unedited raw footage file — it is recommended to use other software that does not have this problem, such as OBS.</li>
                </ul>
            </li>
            <li>
                <strong>Liveplay</strong> (recording the screen on a third-party camera, acceptable if what is happening on the screen is clearly visible, including the necessary indicators) is a suitable option if the player has a <strong>low-performance device</strong> on which the recording level according to option 1 <strong>does not exceed 120 FPS</strong>.
                <ul>
                    <li>The requirement for audio tracks in <em>the unedited raw footage file</em> <strong>does not apply</strong> to this option due to the technical impossibility of such recording.</li>
                    <li>
                        Due to the troubled visibility of the gameplay of the level and the ease of falsifying the recording, this option is <strong>not acceptable for levels in the top-300</strong>.
                        For these levels, and even for those below, it is recommended <strong>to give preference to option 1</strong>, and although it is often not suitable for low-performance devices, <strong>you can try the following</strong>:
                        <ul>
                            <li><strong>use the Click Between Frames mod</strong> &ndash; it makes the game more comfortable and stable, which is especially useful at low FPS;</li>
                            <li><strong>reduce the quality of game textures</strong> in the graphics settings and/or <strong>monitor resolution</strong> in the display settings (<em>this can simulate an increase in input delay</em>);</li>
                            <li><strong>enhance Low Detail Mode</strong> by <em>removing glow, details, unnecessary objects</em> (especially moving ones), <em>adding the Pixelate trigger</em> (the strongest of the proposed tools, and in combination with the Shader trigger and layer editing, it is possible <em>to make the filter not affect the player</em>) and other optimization methods. However, <strong>see section II point 4</strong>;</li>
                            <li><strong>try different settings for your recording software</strong> &ndash; <em>in combination with the above</em>, even on the most low-performance device, with the right settings, you can achieve <em>decent quality with relatively good performance</em>.</li>
                        </ul>
                    </li>
                </ul>
            </li>
            <li>
                <strong>A stream recording</strong> may be accepted as a <em>video recording of a record attempt</em> (preferably with a timecode), <strong>but not as the unedited raw footage file</strong> — the player must do a local recording alongside the livestream, save the file of the local recording to the device's memory while streaming and then upload it to a cloud storage.
            </li>
            <li>
                <strong>A separate recording of clicks/taps on a third-party device's microphone</strong> (for example, a voice recorder) along with a video <strong>is accepted as the unedited raw footage file</strong> only for mobile devices and liveplays. For other cases, there is an alternative in the form of free software that allows to use a mobile device instead of a physical microphone by connecting it via WiFi, USB, or any other way (WoMic, Iriun Webcam, etc.).
            </li>
        </ol>

        <h4>Section II. Third-party interference in the gameplay</h4>
        <p>
            This section is a detailed description of allowed and prohibited options of third-party interference in the gameplay.
            A full list of allowed and prohibited hacks and mods is presented
            <a href="<?= e($modsSheetUrl) ?>" target="_blank" rel="noopener noreferrer">here <?= icon('external', 13) ?></a>.
        </p>
        <ol>
            <li>
                <strong>Any software that distorts the essence of the gameplay is prohibited.</strong> These include:
                <ul>
                    <li>GDBot in any form and any other reproduction of pre-recorded macros;</li>
                    <li>Noclip, No Spikes, Hitbox Multiplier, and any similar utility that changes the way of character's interaction with hitboxes (this also includes the use of the in-game Ignore Damage feature);</li>
                    <li>Speedhack, Game Guardian, Frame Stepper, and similar (which is equivalent to severe slowdown with Lock Delta or abuse of the Smooth Fix function);</li>
                    <li>Instant Complete, Jump Hack, and any other utility that affects game physics or physical constants, such as Speed or Gravity; this includes utilities like Physics Bypass, TPS Bypass, and anything that affects game physics the same way; also, Click Between Frames does not fall under this rule, as its effect on physics applies only to single frames and cannot be <em>consciously controlled by the player</em>;</li>
                    <li>any manipulations intended to deliberately make the level easier, whether it be <em>indirect changes made by the player</em> (see point 4), <em>replacing the level's music with music containing hints for completing the level, following another player in Globed</em>, etc.;</li>
                    <li>Release Dual-Trigger and similar technical settings for magnetic keyboards that make it easier to perform double clicks and spam sections.</li>
                </ul>
            </li>
            <li>
                <strong>Software that makes any cosmetic changes should not <em>simplify the game</em> or <em>affect the operation of gimmicks</em>.</strong> Thus:
                <ul>
                    <li>Mini Cube Icon, No Portal Lightning, RGB Icons, Trail Always Off, High FPS Rotation Fix, and similar settings <strong>are allowed</strong>;</li>
                    <li>No Hide Trigger, No Mirror, No Camera Move/Zoom, Show Hitboxes, Show Layout, Show Trajectory, and similar settings <strong>are prohibited</strong> during record attempt;</li>
                    <li><strong>abuse</strong> of Hide Pause Menu, Trail Always On, No Shaders, No Particles, Pause Countdown, Free Window Resize, and other mods to make levels easier <strong>is prohibited</strong>;</li>
                    <li><strong>texture packs</strong> <em>that change the level decoration, simplify the understanding of hitboxes, and/or make it difficult to read the necessary indicators</em>, as well as <strong>third-party shaders</strong> <em>that change the game's graphics during an attempt</em>, <strong>are prohibited</strong>.</li>
                </ul>
            </li>
            <li>
                <strong>Any software that does not create an unfair advantage and is intended only to increase the comfortability of the gameplay is allowed:</strong>
                <ul>
                    <li>anything that <strong>does not directly affect the record attempt</strong>: Show Hitboxes on Death, StartPos Switcher, Death Tracker, Quests in Pause, and similar;</li>
                    <li>anything that helps with practicing the level — whether it's Speedhack, Hitbox Multiplier, or something else — is allowed <strong>outside of record attempt</strong>;</li>
                    <li>anything that improves the player's technical interaction with the game <strong>without distorting the essence of the gameplay</strong>: RivaTuner, Timer Resolution, FPS Bypass (without restrictions), Zero Delay, Click Between Frames, and similar;</li>
                    <li><strong>hotkey reassignment</strong>, but only as long as <strong>the number of original hotkeys matches the number of final hotkeys</strong> (for example, the number of jump keys must not exceed the original 4).</li>
                </ul>
            </li>
            <li>
                <strong>Changing the level by the player <em>on their copy</em> or <em>on the original level using Level Edit</em> (whether for bug fixes or enhancing Low Detail Mode) is allowed as long as it does not make the level significantly easier.</strong> The general provisions are as follows:
                <ul>
                    <li>removal of <strong>unnatural</strong> amplifiers of statistical significance of attempts is allowed (in particular, this includes any bug fixes <em>for automatic parts of the level</em>, removal of <em>Click Between Frames mod blockers</em> from levels, bug fixes <em>for primitive gameplay elements</em> such as balls sticking to the ceiling or slopes that have changed or become impassable in 2.2);</li>
                    <li>it is allowed to add <strong>speed modifiers</strong> to transitions and <strong>Song triggers</strong> to restore the synchronization of music with gameplay, if this does not affect gameplay in any way;</li>
                    <li><strong>changing/darkening colors, removing pulses</strong>, and the like is allowed if there are accompanying health problems, whether it be color blindness, eye accommodation disorders, pathological photosensitivity, glaucoma, epilepsy, or other (<strong>should be agreed upon with the list staff</strong>);</li>
                    <li><strong>strong Low Detail Mode is prohibited for memory levels</strong> (Super Probably Level, Requiem, and similar);</li>
                    <li><strong>intentional level nerfing</strong> (by moving spikes, saws, entire structures, and more; this is equivalent to using software that distorts the essence of the gameplay!) <strong>is prohibited</strong>;</li>
                    <li>all other changes <strong>must be discussed with the list staff</strong> to avoid unexpected problems.</li>
                </ul>
            </li>
        </ol>

        <h4>Section III. In-game conventions</h4>
        <ol>
            <li>
                <strong>Currently, only records set on the current version of the game (2.2) are accepted.</strong>
                As for old records on older versions, they may be accepted if there is convincing evidence that the version used at the time the record was set was current (e.g., the date the video was uploaded).
                <em>As an exception</em>, records on version 2.11 are accepted if they were set before January 21st, 2026.
            </li>
            <li>
                <strong>Any features available in the vanilla version of the game</strong>, such as No Shake, Disable Gravity Effect, and others, <strong>are allowed for use</strong>, except when used for purposes other than their intended use.
                Thus, the use of Ignore Damage is <strong>prohibited</strong> if the player sets a record <em>on their copy of the level</em> (equivalent to using Noclip), and <strong>setting a record directly in the level editor</strong> is not considered equivalent to setting a record.
            </li>
            <li>
                <strong>Records set using the following game vulnerabilities are not accepted:</strong>
                <ul>
                    <li><strong>pause buffering</strong> (repeating the pause at a long distance to nerf spam sections and precise clicks);</li>
                    <li><strong>deliberately slowing down the game using Smooth Fix</strong> (equivalent to using Speedhack);</li>
                    <li><strong>abuse of changing the FPS value</strong> to <em>manipulate frame/tick alignment</em>, resulting in their specific location and thereby nerfing precise clicks.</li>
                </ul>
            </li>
            <li>
                <strong>The following situations are considered equivalent to setting a record:</strong>
                <ul>
                    <li>Noclip Accuracy 100% (0 deaths; a list of used hacks is shown in the video);</li>
                    <li>1st attempt in Practice Mode (without the Show Hitboxes function enabled, including the one built into the vanilla game);</li>
                    <li>playing in Death Link mode (Globed);</li>
                    <li>playing with StartPos at 0.00% (mainly applies to StartPos Switcher);</li>
                    <li>the player completing the entire gameplay and then exiting <em>during the automatic part and/or before the end screen</em> (however, the player must reach it if the cheat indicator is only displayed there);</li>
                    <li>prolonged/repeated pausing during an attempt (however, without abuse!);</li>
                    <li><strong>but not playing in the editor!</strong> (see point 2).</li>
                </ul>
            </li>
            <li>
                <strong>Any paths available in the current version of the level</strong>, whether they are color modes provided by the level creator or various strategies, skips, <strong>are allowed for use</strong>, except for those <em>that bypass entire parts of the level</em>.
            </li>
            <li>
                <strong>Changing (updating) the level by the creator entails:</strong>
                <ul>
                    <li>replacement of the level verifier <em>if another player becomes the verifier</em> (in which case the previous verifier becomes the first victor);</li>
                    <li>a general prohibition on further completions of the old version of the level in any case;</li>
                    <li>rejection of all records <em>if the level has become more difficult</em>;</li>
                    <li>the possibility of reviewing records that were rejected due to changes to the level by the player that were deemed unacceptable but <strong>made by the creator</strong> in the new version (this is considered sufficient grounds for approving the same changes); to do this, <em>you must submit a request to the list staff</em>.</li>
                </ul>
            </li>
        </ol>
    </div>

    <div class="dll-guide-subsection" id="records-cheating">
        <h3>The concept of cheating and the penalty system</h3>
        <p>
            <strong>Cheating</strong> is understood to mean the abuse of software that distorts the essence of the game process (see above),
            as well as <strong>any act of tampering the proof of legitimacy</strong>, whether it be <em>superimposing clicks/taps, cutting the footage, stealing someone else's video</em>,
            or any other manipulation designed to pass off a hacked record as a legitimate one.
        </p>
        <p>
            If a player is suspected of cheating, <strong>the list staff has the right</strong> <em>to reject the record</em> <strong>and request</strong>
            and/or <strong>require additional proof of legitimacy on an ongoing basis</strong> (see above). If the suspicion of cheating
            <em>is confirmed</em> or <em>not disproven for some reason</em>, <strong>a decision is made to punish the player</strong>.
        </p>
        <p><strong>The penalty system is as follows:</strong></p>
        <ol>
            <li>
                If there is no direct evidence of cheating, <strong>the list staff do not have the right to ban the player</strong> — as a rule, the record is simply rejected.
                In particular, this includes cases where proof of the legitimacy of a previously accepted record has been lost for some reason (for example, it was deleted by the player themselves),
                which prevents it from being re-verified. Therefore, it is recommended <em>to store such evidence</em> in some way to avoid unexpected problems.
            </li>
            <li>
                If the player cheated accidentally and <strong>can prove it to the list staff</strong>, the record is simply rejected <em>without further restrictions</em>.
            </li>
            <li>
                If the player cheated intentionally, they will be <strong>banned</strong>:
                <ul>
                    <li>the first time <strong>for 6 months</strong>;</li>
                    <li>the second time <strong>permanently</strong> (<em>it is possible to have the ban lifted, but only in special cases</em>).</li>
                </ul>
                <p style="margin-top: 8px;">
                    In addition, the player will also receive a &ldquo;Former cheater&rdquo; badge, which <strong>will be permanently attached to their profile</strong> and will continue to signal the violation.
                </p>
            </li>
            <li>
                If the player confesses to cheating, <strong>the term of the first ban is reduced to 4 months</strong>.
                Thus, timely confession to cheating <em>is welcomed</em> and even <em>encouraged</em>, but the badge is still issued,
                and <strong>the term of the second ban remains permanent</strong>.
            </li>
            <li>
                If a player has created a second account, whether to evade a ban, impersonate another person, or even for no particular reason, the first (main) account will be <strong>banned for 6 months</strong>, and the second will be deleted without the option of recovery.
            </li>
            <li>
                If two or more players share one account, <strong>each of their main accounts will be banned for 6 months</strong>, and the shared account will be deleted without the option of recovery.
            </li>
            <li>
                There are other grounds for banning a player: suspicious activity, unacceptable nickname (containing <em>profanity, racist remarks, insults, threats</em>, etc.), mass promotion of cheating, or interference with the website's operation (<em>troll records</em>, etc.) — <strong>such cases are investigated individually</strong>.
            </li>
        </ol>
    </div>
</section>

<!-- 3. Level Placement -->
<section class="dll-card dll-guide-section dll-guide-prose" id="placement">
    <h2 class="dll-guide-section-head"><?= icon('list', 22) ?><span>Placement of levels</span></h2>

    <div id="placement-overview">
        <p>
            This section of the guidelines contains information about <strong>the procedure of placing levels</strong> on the main page of the list,
            including <strong>selection criteria</strong> and the process of <em>determining</em> and <em>adjusting</em> their positions.
        </p>
        <p>
            Next, there is a division between what concerns <strong>the Classic list</strong> and what concerns <strong>the Upcoming list</strong>.
        </p>
    </div>

    <div class="dll-guide-subsection" id="placement-classic">
        <h3>Classic list</h3>
        <p>
            As a rule, high-difficulty levels quickly gain popularity after verification and <strong>are easily noticed by the list staff</strong>,
            after which they go through the following two processes and <strong>are added to the list</strong>. However, <em>some levels, for various reasons, do not receive the attention they deserve</em>,
            so any player can suggest a level <strong>exclusively via the website</strong> on the <a href="<?= e($submitLevelUrl) ?>">Submit Level</a> page —
            this does not reduce the chance of passing the selection, but on the contrary, only <strong>helps to draw attention to the level</strong> and thus gives it the opportunity
            to get on the list <strong>even despite all the reasons</strong> why it was not noticed.
        </p>
        <p>
            Levels that pass the selection process appear on the <a href="<?= e($pendingUrl) ?>"><strong>Pending</strong></a> page on the website.
            There you can also find information about <strong>the approximate position</strong> of a particular level. It will be added to the list as soon as <strong>its exact position is determined</strong>.
        </p>

        <h4>Level selection</h4>
        <p>
            Levels are selected from those <strong>published on the game's official servers</strong>.
            If a level <em>is published on a private server</em>, it will not be considered at all.
        </p>
        <p><strong>The selection criteria are as follows:</strong></p>
        <ol>
            <li>
                <strong>The level must be based on the Classic game type.</strong> <em>There is currently no platformer list.</em>
            </li>
            <li>
                <strong>The level's difficulty should be Extreme Demon</strong>, <em>including switching</em> between Insane/Extreme (the approximate minimal difficulty is stated to be Leyak).
                Levels that are comparable in difficulty to Extreme Demons but are rated Insane Demon in-game may also be included in the list.
            </li>
            <li>
                <strong>If the 2-Player Mode option is included in the level</strong>, it should serve as a simple addition to some gameplay concept (for example, as in poocu or GRIEF), and it should be easier to complete the duals alone.
                <em>There is currently no list for full 2-Player Mode levels.</em>
                Also, referring to point 1, <em>any imitation of a Platformer-type game based on the 2-Player Mode option</em> is excluded.
            </li>
            <li>
                <strong>The level must have at least some potential to be rated in the game.</strong> There are some general criteria to define such a level:
                <ol>
                    <li>level duration is <strong>Medium or higher</strong> <em>(from 30 seconds)</em>;</li>
                    <li>the proposed version of the level is <strong>official</strong> <em>(recognized by its original creator)</em>;</li>
                    <li>the level is complete/final — it is not <em>humorous</em> or <em>parodic</em> in nature, does not have <em>an open secret path leading directly to 100%</em>, is <em>not currently being completed or reworked</em>, has not already been officially released <em>in another form</em>, and so on;</li>
                    <li>the level is <strong>original</strong> &ndash; it does not contain stolen elements of decoration, gameplay, etc.;</li>
                    <li>there is <strong>a convincing video verification of the level</strong> that complies with our record acceptance procedure;</li>
                    <li>the level <strong>does not contain NSFW, NSFL</strong>, or similar <strong>elements</strong>, as well as <em>profanity, racist remarks, insults, threats</em>, which applies to both <strong>the content of the level</strong> and <strong>its name</strong> <em>(in general, this corresponds to the age restriction of the game itself)</em>;</li>
                    <li>the level's <strong>quality</strong> bar (including the <em>idea and its implementation, composition, use of colors, overall combination of objects</em>, etc.) <strong>meets modern standards</strong> — it is comparable to the levels that were rated at the time of its release;</li>
                    <li>if the level's decoration is <strong>deliberately designed in an old style</strong> (for example, 1.9), it has been competently reimagined/modernized in accordance with modern standards;</li>
                    <li>if the level's gameplay is varied (including <em>skips, mazes</em>, and accidental <em>differences in gameplay with Low Detail Mode</em>), <strong>there are not too many options</strong> for completing it, or they <strong>do not differ excessively in difficulty</strong>.</li>
                </ol>
            </li>
        </ol>
        <p>
            <strong>If a level has already been rated</strong>, it is assumed that all of the above applies to it, and it is added <strong>without regard to this point</strong>,
            even if it was previously rejected — this happens due to the unpredictability of the game developer in terms of level rating criteria.
        </p>
        <p>
            If the level <strong>meets all of the above criteria</strong>, it is considered to <strong>have passed the selection process</strong>,
            and then the process of determining its position begins.
        </p>
        <p>
            Passing the selection process <strong>is not a one-time event</strong> — if the level ceases to meet any of the criteria,
            whether as a result <em>of a change (update) by the creator</em> or <em>a review under points 4.7, 4.8, or 4.9 requiring subjective assessment</em>,
            <strong>it is removed from the list</strong> until it meets the criteria again.
        </p>

        <h4>Determining and adjusting level positions</h4>
        <p>
            The position of a level is determined by <strong>statistical calculations</strong> based on the opinions of players who have passed it or made significant progress <em>(from ~50% of the level's difficulty)</em>.
        </p>
        <p><strong>This is done in several stages:</strong></p>

        <div class="dll-guide-stages">
            <!-- Stage 1 -->
            <div class="dll-guide-stage">
                <div class="dll-guide-stage-head">
                    <span class="dll-guide-stage-num">1</span>
                    <span class="dll-guide-stage-title">Collecting opinions</span>
                </div>
                <p>
                    <strong>Opinions</strong> are collected in the form of <em>personal conversations with players, from descriptions of video recordings of records</em>,
                    or on the <em>Pro server</em>, which is available to players who have beaten at least one top 150 level or have beaten more than 100 levels in total.
                    In order to maximize the relevance of the level's position and optimize the work, <strong>each opinion is given a 12-month expiration date</strong>
                    <em>(depending on the popularity of the level, this may be reduced to 6 months)</em>, which is ignored <strong>only if the level highly lacks any opinions</strong>.
                </p>
                <p>
                    Refusal to cooperate with a player on the issue of opinions is <strong>possible on both sides</strong> — on the part of the player in the event of their arbitrary refusal,
                    and on the part of the list staff if the player is caught attempting to <strong>deliberately distort the position of the level</strong> by providing <em>inaccurate information</em>
                    about its difficulty, whether jokingly or by deliberately underrating/overrating it.
                </p>
                <p>
                    For new levels, or levels <em>that have undergone significant updates</em>, on which players <strong>have not yet made significant progress</strong>,
                    it is possible to involve <strong>playtesters</strong> — <em>a group of trusted players who cooperate with the list in quickly determining the difficulty of levels</em>.
                    Their opinions are given lower priority (i.e., they have <em>less weight w<sub>j</sub></em>, see below) and <strong>only until</strong> a sufficient number of significant progresses or completions of the level <strong>have been achieved</strong>.
                </p>
                <p>
                    Thus, a sample of player opinions <em>n</em> for level X is formed. Next, they are <strong>formalized</strong> and <strong>mathematical operations</strong> are performed on them.
                </p>
            </div>

            <!-- Stage 2* -->
            <div class="dll-guide-stage">
                <div class="dll-guide-stage-head">
                    <span class="dll-guide-stage-num">2*</span>
                    <span class="dll-guide-stage-title">Opinion alignment</span>
                </div>
                <p>
                    The opinion <em>m<sub>j</sub></em> of player <em>j</em> is accepted <strong>in the following format</strong>: &ldquo;level X is easier than ... (level A), is harder than ... (level Z)&rdquo;.
                    The player can immediately state a specific position, in which case further actions <em>(up to likening it to the number <span class="dll-math-bar">m</span><sub>j</sub>)</em>
                    can be omitted, as they will not affect the result, but in most cases, the work is initially carried out <strong>using this format of opinions</strong>.
                </p>
                <p>
                    From this, we get <strong>the range of positions</strong> at which level X can be according to the player's opinion, or <strong>the set</strong>
                    <em>m<sub>j</sub></em> = {<em>u<sub>j</sub></em>, <em>u<sub>j</sub></em> + 1, ..., <em>l<sub>j</sub></em>}, where <em>u<sub>j</sub></em> is the highest position and <em>l<sub>j</sub></em> is the lowest.
                </p>
                <p>
                    Often, to obtain <em>u<sub>j</sub></em> and <em>l<sub>j</sub></em>, it is not enough to simply take the positions of levels A and Z, respectively —
                    it should be taken into account that <strong>level X itself can shift the others</strong> as it moves, changing their positions.
                </p>
                <p>
                    Therefore, <strong>positions of level A</strong> &ndash; <strong><em>h<sub>j</sub><sup>&lt;</sup></em></strong> <em>(position h, smaller than the desired one in the opinion of the player j)</em>,
                    <strong>level Z</strong> &ndash; <strong><em>h<sub>j</sub><sup>&gt;</sup></em></strong> <em>(position h, larger than the desired one in the opinion of the player j)</em>,
                    as well as <strong>the old position of level X &ndash; <em>h<sub>0</sub></em></strong> are introduced separately.
                    If the level is being placed for the first time, any position <em>larger than the lowest one in the list</em> is suitable as <em>h<sub>0</sub></em>.
                </p>
                <p>
                    Then, it is convenient to imagine that level X <strong>will not be able to replace level A</strong> from its position <strong>if it was below it</strong>,
                    since in this case it <strong>will become harder</strong>, which contradicts the player's opinion, and therefore its highest position in this case is
                    <strong><em>u<sub>j</sub></em> = <em>h<sub>j</sub><sup>&lt;</sup></em> + 1</strong>. If it was above, then <em>u<sub>j</sub></em> = <em>h<sub>j</sub><sup>&lt;</sup></em>.
                </p>
                <p>
                    Similarly, level X <strong>will not be able to replace level Z</strong> from its position <strong>if it was above it</strong>,
                    since in this case it <strong>will become easier</strong>, which contradicts the player's opinion, and therefore its lowest position in this case is
                    <strong><em>l<sub>j</sub></em> = <em>h<sub>j</sub><sup>&gt;</sup></em> &minus; 1</strong>. If it was below, then <em>l<sub>j</sub></em> = <em>h<sub>j</sub><sup>&gt;</sup></em>.
                </p>
                <p>
                    Mathematically, this is represented as systems of equations, and the additional unit is assigned to <em>h<sub>j</sub><sup>*</sup></em> in the form of the letter <em>s<sub>j</sub><sup>*</sup></em>:
                </p>

                <div class="dll-math-block">
                    <div class="dll-math-system">
                        <span class="dll-math-brace" aria-hidden="true"><?= $braceSvg ?></span>
                        <div class="dll-math-cases">
                            <div><strong><em>u<sub>j</sub></em> = <em>h<sub>j</sub><sup>&lt;</sup></em> + <em>s<sub>j</sub><sup>&lt;</sup></em></strong>,</div>
                            <div><strong><em>l<sub>j</sub></em> = <em>h<sub>j</sub><sup>&gt;</sup></em> &minus; <em>s<sub>j</sub><sup>&gt;</sup></em></strong>.</div>
                        </div>
                    </div>
                    <div class="dll-math-system">
                        <span class="dll-math-lhs"><strong><em>s<sub>j</sub><sup>&lt;</sup></em></strong> =</span>
                        <span class="dll-math-brace" aria-hidden="true"><?= $braceSvg ?></span>
                        <div class="dll-math-cases">
                            <div><strong>1</strong>, <em>h<sub>0</sub></em> &gt; <em>h<sub>j</sub><sup>&lt;</sup></em>,</div>
                            <div><strong>0</strong>, <em>h<sub>0</sub></em> &lt; <em>h<sub>j</sub><sup>&lt;</sup></em>.</div>
                        </div>
                    </div>
                    <div class="dll-math-system">
                        <span class="dll-math-lhs"><strong><em>s<sub>j</sub><sup>&gt;</sup></em></strong> =</span>
                        <span class="dll-math-brace" aria-hidden="true"><?= $braceSvg ?></span>
                        <div class="dll-math-cases">
                            <div><strong>0</strong>, <em>h<sub>0</sub></em> &gt; <em>h<sub>j</sub><sup>&gt;</sup></em>,</div>
                            <div><strong>1</strong>, <em>h<sub>0</sub></em> &lt; <em>h<sub>j</sub><sup>&gt;</sup></em>.</div>
                        </div>
                    </div>
                </div>

                <p>
                    Thus, the set <strong><em>m<sub>j</sub></em></strong> = {<strong><em>u<sub>j</sub></em></strong>, <strong><em>u<sub>j</sub></em> + 1</strong>, ..., <strong><em>l<sub>j</sub></em></strong>} is defined,
                    which is already considered to be <strong>a representation of the player's opinion</strong>.
                </p>
                <p>
                    Next, it <strong>is likened to the number <em><span class="dll-math-bar">m</span><sub>j</sub></em></strong>. It is reasonable to represent this number as
                    <strong>the median of the set <em>m<sub>j</sub></em></strong>, and since this set is ordered by definition and has a uniform step equal to one,
                    to find this number it is necessary and sufficient <strong>to add the extreme elements</strong> <em>u<sub>j</sub></em> + <em>l<sub>j</sub></em> <strong>and divide them in half</strong>:
                </p>

                <div class="dll-math-block">
                    <div class="dll-math-expr">
                        <strong><em><span class="dll-math-bar">m</span><sub>j</sub></em></strong> =
                        <span class="dll-math-frac">
                            <span class="dll-math-num"><em>u<sub>j</sub></em> + <em>l<sub>j</sub></em></span>
                            <span class="dll-math-den">2</span>
                        </span>
                    </div>
                </div>

                <p>Thus, <strong>the opinion <em><span class="dll-math-bar">m</span><sub>j</sub></em> of the player <em>j</em></strong> is determined.</p>
                <p class="dll-guide-note">
                    <em>* These manipulations are performed with each individual opinion from the sample, and the result is a set M = {<span class="dll-math-bar">m</span><sub>1</sub>, <span class="dll-math-bar">m</span><sub>2</sub>, ..., <span class="dll-math-bar">m</span><sub>n</sub>} of n opinions of players on level X.</em>
                </p>
            </div>

            <!-- Stage 3* -->
            <div class="dll-guide-stage">
                <div class="dll-guide-stage-head">
                    <span class="dll-guide-stage-num">3*</span>
                    <span class="dll-guide-stage-title">Determining the weight of an opinion</span>
                </div>
                <p>
                    Of course, there are circumstances <em>that distort or reinforce</em> a player's perception of a level's position — whether it is <em>a lack of records on levels of the same difficulty range</em>,
                    or, conversely, <em>an excess</em>, or <em>unusual experience with the level</em>, and so on — in such cases, their opinion will obviously have <strong>a different priority or statistical weight</strong>.
                    Therefore, at this stage, the concept of <strong>the weight <em>w<sub>j</sub></em> of an opinion of the player <em>j</em></strong> is introduced.
                </p>
                <p>
                    The weight <em>w<sub>j</sub></em> of an opinion is selected <strong>individually</strong>, since such circumstances are almost always a combination of smaller, common cases.
                    However, it is reasonable to determine <strong>the coefficients <em>k</em></strong> for these cases themselves and calculate the weight <em>w<sub>j</sub></em> as <strong>the product of the corresponding coefficients</strong>.
                </p>
                <p>
                    Of course, it is impossible to objectively evaluate such coefficients, but it is possible to establish <strong>a strict gradation</strong> for them, which, if followed,
                    <strong>will bring us as close as possible to an objective result</strong>. Thus, <strong>a system of coefficients <em>k</em></strong> is defined:
                </p>

                <div class="dll-guide-coeff-box">
                    <h5>General cases:</h5>
                    <ul>
                        <li>the level has not been beaten, but there is significant progress &ndash; <strong>0.70</strong>;</li>
                        <li>playtester's opinion without significant progress &ndash; <strong>0.35</strong>;</li>
                        <li>unusual experience with the level <em>(including lucky or unlucky experience, unusual conditions for the player, etc.)</em> &ndash; <strong>0.75</strong>;</li>
                        <li>excessively long completion time &ndash; <strong>0.85</strong>;</li>
                        <li>the level is matching the player's skillset &ndash; <strong>0.85</strong>;</li>
                        <li>excessively long time since completion <em>(more than 6 months ago)</em> &ndash; <strong>0.90</strong>;</li>
                        <li>repeated completion of level X and comparison with newly acquired experience &ndash; <strong>1.10</strong>;</li>
                        <li>a satire or implausible opinion <em>(e.g., Abyss of Darkness is easier than Tartarus)</em> &ndash; <strong>0.00</strong>;</li>
                        <li>verifier's opinion <em>if it differs significantly from the opinions of the victors</em> &ndash; <strong>0.00</strong>;</li>
                        <li>excessively vague opinion <em>(e.g., between Acheron and Tartarus)</em> or no opinion at all &ndash; <strong>0.00</strong>;</li>
                        <li><em>if the gameplay of the level is variable and the paths differ excessively in difficulty</em>, and the player takes the more difficult path &ndash; <strong>***</strong> <em>(depending on the difference in difficulty)</em>;</li>
                    </ul>

                    <h5>Completing the level as the player's new hardest:</h5>
                    <ul>
                        <li>without jumping to the next difficulty range &ndash; <strong>1.00</strong>;</li>
                        <li>
                            with a jump:
                            <ul>
                                <li><strong>on 1</strong> difficulty range &ndash; <strong>0.70</strong>;</li>
                                <li><strong>on 2</strong> difficulty ranges &ndash; <strong>0.60</strong>;</li>
                                <li>
                                    <strong>on 3+</strong> difficulty ranges &ndash; <strong>0.00</strong>;
                                    <ul>
                                        <li><em>however, if there is significant progress at a level of the same difficulty range &ndash; 0.40;</em></li>
                                    </ul>
                                </li>
                            </ul>
                        </li>
                    </ul>

                    <h5>Records on levels of the same difficulty range:</h5>
                    <ul style="margin-bottom: 0;">
                        <li>not so many completions &ndash; <strong>1.00</strong>;</li>
                        <li>many completions &ndash; <strong>1.05</strong>;</li>
                        <li>
                            <strong>no completions of the levels of this difficulty range, only significant progress</strong> &ndash; <strong>0.70</strong>;
                            <ul>
                                <li><em>however, if the level lacks opinions &ndash; 1.00;</em></li>
                            </ul>
                        </li>
                        <li>
                            <strong>no completions and no significant progress on the levels of this difficulty range</strong> &ndash; <strong>0.00</strong>;
                            <ul>
                                <li><em>however, if the level lacks opinions &ndash; 0.30.</em></li>
                            </ul>
                        </li>
                    </ul>
                </div>

                <p><strong>In total,</strong></p>
                <div class="dll-math-block">
                    <div class="dll-math-expr">
                        <strong><em>w<sub>j</sub></em></strong> =
                        <span class="dll-math-op">
                            <span class="dll-math-op-sym">&prod;</span>
                            <span class="dll-math-op-sub"><em>i</em></span>
                        </span>
                        <strong><em>k<sub>i</sub></em></strong>,
                    </div>
                </div>
                <p class="dll-guide-note"><em>where <strong>k</strong> is the corresponding coefficient in the system above.</em></p>
                <p>Thus, <strong>the weight <em>w<sub>j</sub></em> of the player's opinion <em>j</em></strong> is determined.</p>
                <p class="dll-guide-note">
                    <em>* These manipulations are performed with each individual opinion from the sample, and the result is a set of W = {w<sub>1</sub>, w<sub>2</sub>, ..., w<sub>n</sub>} weights of n opinions of players on level X, where each j-th element is matched to the j-th element of the set M of opinions according to the player's j correspondence.</em>
                </p>
            </div>

            <!-- Stage 4 -->
            <div class="dll-guide-stage">
                <div class="dll-guide-stage-head">
                    <span class="dll-guide-stage-num">4</span>
                    <span class="dll-guide-stage-title">Determining the position</span>
                </div>
                <p>
                    To find the position <em>h</em> of level X based on the obtained sets <em>M</em> of opinions and <em>W</em> of their weights,
                    <strong>the weighted arithmetic mean formula</strong> is used. Since the result is usually a fractional number,
                    the concept of <strong>an estimated position <em>&#293;</em></strong> <em>(h with a hat)</em> is introduced first:
                </p>

                <div class="dll-math-block">
                    <div class="dll-math-expr">
                        <strong><em>&#293;</em></strong> =
                        <span class="dll-math-frac">
                            <span class="dll-math-num">&Sigma;<sub><em>j</em></sub> <em>w<sub>j</sub></em> <span class="dll-math-bar">m</span><sub><em>j</em></sub></span>
                            <span class="dll-math-den">&Sigma;<sub><em>j</em></sub> <em>w<sub>j</sub></em></span>
                        </span>
                    </div>
                </div>

                <p>
                    Further rounding to an integer <strong>depends on the old position <em>h<sub>0</sub></em></strong> &ndash; again,
                    <strong>the shift of other levels</strong> when moving level X should be taken into account.
                </p>
                <p>
                    If the estimated position <em>&#293;</em> is <strong>less than</strong> the <strong>old one <em>h<sub>0</sub></em></strong> (i.e., the level will be raised on the list),
                    then the rounding is <strong>strictly in the larger direction</strong>. It is convenient to imagine that <em>&#293;</em> = 11.2 &ndash; if rounded to 11,
                    the level will become <strong>harder than the one it did not reach according to estimates</strong>, which contradicts them, and therefore the position will be rounded to 12.
                </p>
                <p>
                    Similarly, if the estimated position <em>&#293;</em> is <strong>bigger than</strong> the <strong>old one <em>h<sub>0</sub></em></strong> (i.e., the level will be lowered on the list),
                    then the rounding is <strong>strictly in the smaller direction</strong>. It is convenient to imagine that <em>&#293;</em> = 11.8 &ndash; if rounded up to 12,
                    the level will become <strong>easier than the one that was exceeded according to the estimates</strong>, which contradicts them, and therefore the position will be rounded to 11.
                </p>
                <p>Mathematically, this is represented as a system of equations:</p>

                <div class="dll-math-block">
                    <div class="dll-math-system">
                        <span class="dll-math-lhs"><strong><em>h</em></strong> =</span>
                        <span class="dll-math-brace" aria-hidden="true"><?= $braceSvg ?></span>
                        <div class="dll-math-cases">
                            <div><strong>&lceil;<em>&#293;</em>&rceil;</strong>, <em>h<sub>0</sub></em> &gt; <em>&#293;</em></div>
                            <div><strong>&lfloor;<em>&#293;</em>&rfloor;</strong>, <em>h<sub>0</sub></em> &lt; <em>&#293;</em></div>
                        </div>
                    </div>
                </div>

                <p>Thus, <strong>the position <em>h</em> of level X</strong> is determined.</p>
                <p>
                    After that, level X is <strong>added to the position <em>h</em></strong> if it is placed for the first time,
                    or <strong>moved from the <em>h<sub>0</sub></em> position to the <em>h</em></strong>.
                </p>
            </div>

            <!-- Stage 5 -->
            <div class="dll-guide-stage">
                <div class="dll-guide-stage-head">
                    <span class="dll-guide-stage-num">5</span>
                    <span class="dll-guide-stage-title">Adjusting the position</span>
                </div>
                <p>
                    This stage is <strong>the closing one</strong>, because the process of adjusting the position is <strong>essentially identical</strong> to its initial definition,
                    including the definition of the sets <em>M</em> of opinions and <em>W</em> of their weights, and differs only <strong>in the position <em>h<sub>0</sub></em></strong>, which is taken as the current <em>h</em>.
                </p>
                <p>
                    Therefore, it actually consists of <strong>returning to the first stage and re-collecting opinions</strong>, following each step again.
                </p>
                <p>
                    <strong>The reasons for adjusting the position</strong> can be very different &ndash; whether <em>it is an update based on new player opinions, a level update by the creator</em>,
                    or <em>a discovery of an error in previous calculations</em> &ndash; the decision to do so is often made by the list staff <strong>without an external request</strong>.
                    However, a player may request it, <strong>stating the reason</strong>, and if it is <strong>reasonable</strong>, the adjustment will be made as soon as possible.
                </p>
            </div>
        </div>
    </div>

    <div class="dll-guide-subsection" id="placement-upcoming">
        <h3><a href="<?= e($upcomingUrl) ?>" style="color: inherit; text-decoration: none;">Upcoming list</a></h3>
        <p>
            There are significantly more unknown levels among the upcoming ones, so <strong>player suggestions</strong> form the basis for compiling the list.
            If a suggested level has prospects for further advancement and <strong>meets the selection criteria for the Classic list</strong> (see above), it will be added.
        </p>
        <p>
            It is often impossible to <strong>determine the position of an upcoming level</strong> due to <em>the privacy of its copy</em> and other reasons.
            Therefore, in order to avoid unreliable information, the list is divided into <strong>tiers</strong> according to their estimated difficulty on the Classic list:
        </p>
        <ul>
            <li><strong>The hardest levels</strong> (#1);</li>
            <li><strong>Main List levels</strong> (#2 &ndash; #75);</li>
            <li><strong>Extended List levels</strong> (#76 &ndash; #150);</li>
            <li><strong>Advanced List levels</strong> (#151 &ndash; #300).</li>
        </ul>
        <p>Levels that claim lower positions are not added at all.</p>
        <p>Within a single tier, levels are sorted <strong>alphabetically</strong>.</p>
        <p>
            <strong>The tier to which a level will be assigned</strong> is determined based on all available information, whether it be <em>statements from players who have a copy of it</em>
            or <em>an approximate estimation of its difficulty based on video footage</em>. Other sources are not excluded, so if you have <strong>more accurate information</strong>
            than what is presented in the list, you can report it directly to the list staff for correction.
        </p>
    </div>
</section>

<!-- 4. Player Profile -->
<section class="dll-card dll-guide-section dll-guide-prose" id="profile">
    <h2 class="dll-guide-section-head"><?= icon('user', 22) ?><span>Player profile</span></h2>

    <div id="profile-overview">
        <p>
            This section of the guidelines contains information about <strong>everything related to a player profile</strong>, including
            <strong>personalization rules</strong>, <strong>the principle of level division</strong>, and
            <strong>the scoring system</strong> <em>that determines <strong>a player's place in the rankings</strong></em>.
        </p>
    </div>

    <div class="dll-guide-subsection" id="profile-personalization">
        <h3>Personalization &ndash; nickname, flag, badge</h3>
        <p>
            Players can <strong>personalize their profiles</strong> by submitting a request <em>directly to a List Moderator</em>
            or <em>in the appropriate channel</em> on the official Discord server: <strong>#name-reqs</strong> for nicknames and
            <strong>#flag-reqs</strong> for flags. There is <strong>a frequency limit</strong> for such requests for nicknames,
            flags, and badges separately, which is <strong>2 weeks</strong>.
        </p>
        <p>
            There are <strong>limits to what is allowed</strong>, and not every request will be accepted. Below are
            <strong>the specific rules for nicknames</strong>, <strong>flags</strong>, and <strong>badges</strong> that a player's request must meet.
            Frequent violations may result in <strong>an increase in the frequency limit for requests</strong>, and in special cases, <strong>permanent</strong>.
        </p>

        <div class="dll-guide-callout">
            <div class="dll-guide-callout-title"><?= icon('type', 16) ?><span>A nickname is approved if it:</span></div>
            <ul style="margin-bottom: 0;">
                <li>contains <strong>at least 2</strong> and no more than 24 <strong>characters</strong>, which may only be <em>Latin</em> or <em>Cyrillic letters</em>, <em>numbers</em>, and <em>underscores</em> (&ldquo;_&rdquo;, but no more than once in a row);</li>
                <li>is limited to <strong>one script</strong> (for example, <em>only Latin</em> or <em>only Cyrillic</em>);</li>
                <li><strong>is easy to read</strong> — it is not &ldquo;unreadable&rdquo; due to the use of <em>random numbers and symbols</em>, does not contain <em>overly long chains of identical symbols</em> (&ldquo;aaaaaa...&rdquo;) and so on;</li>
                <li><strong>refers</strong> in some way <strong>to the player's nickname on other social media</strong>;</li>
                <li><strong>is unique</strong> at least within the list, while <strong>not misleading</strong> by associating with <em><strong>famous people</strong></em>, including other players;</li>
                <li><strong>does not contain</strong> <em>obscene expressions, profanity, racist remarks, insults, threats, personal information</em>, and the like (<strong>the player may be banned!</strong>).</li>
            </ul>
        </div>

        <div class="dll-guide-callout">
            <div class="dll-guide-callout-title"><?= icon('globe', 16) ?><span>Flag requirements</span></div>
            <p style="margin-bottom: 0;">
                The flag is set solely <strong>on the basis of residence</strong>, <strong>citizenship</strong>, or <strong>ethnic affiliation</strong> with a country.
            </p>
        </div>

        <div class="dll-guide-callout">
            <div class="dll-guide-callout-title"><?= icon('trophy', 16) ?><span>Badge categories</span></div>
            <p>The badge is issued upon proven membership in one of the following player categories:</p>
            <ul style="margin-bottom: 0;">
                <li><strong>PC Player</strong> &ndash; plays only on a PC;</li>
                <li><strong>Mobile Player</strong> &ndash; plays only on a mobile device;</li>
                <li><strong>Former Cheater</strong> &ndash; previously intentionally cheated a record that was submitted to the list;</li>
                <li><strong>Contributor</strong> &ndash; contributed to the list.</li>
            </ul>
        </div>
    </div>

    <div class="dll-guide-subsection" id="profile-division">
        <h3>Level division</h3>
        <p>
            Levels in the profile are divided according to <strong>their position in relation to certain intervals</strong>, which have been given the following names:
        </p>
        <div class="dll-guide-tier-grid">
            <div class="dll-guide-tier-card">
                <span class="dll-guide-tier-range">#1 &ndash; #75</span>
                <span class="dll-guide-tier-name">Main List</span>
            </div>
            <div class="dll-guide-tier-card">
                <span class="dll-guide-tier-range">#76 &ndash; #150</span>
                <span class="dll-guide-tier-name">Extended List</span>
            </div>
            <div class="dll-guide-tier-card">
                <span class="dll-guide-tier-range">#151 &ndash; #300</span>
                <span class="dll-guide-tier-name">Advanced List</span>
            </div>
            <div class="dll-guide-tier-card">
                <span class="dll-guide-tier-range">#301+</span>
                <span class="dll-guide-tier-name">Unbounded List</span>
            </div>
        </div>
    </div>

    <div class="dll-guide-subsection" id="profile-points">
        <h3>Points and ranking</h3>
        <p>
            Each player's profile shows <strong>the number of points</strong> awarded for all of their records combined and their
            <strong>ranking among other players</strong> based on this number. The <strong>point system</strong> and
            <strong>ranking interpretation</strong> are explained below.
        </p>

        <h4>Points for levels</h4>
        <p>
            <strong>The number of points <em>P</em> for levels</strong> is calculated <em>depending on the position h of a particular level</em>,
            so the concept <strong>of the function <em>P(h)</em></strong> is immediately introduced. At the moment, the points function <em>P(h)</em> is
            <strong>piecewise-defined</strong>, i.e., its formula <em>depends on the interval of positions h under consideration</em>.
        </p>

        <h5>#1 &ndash; 150:</h5>
        <p>
            Let's consider <strong>the interval of positions <em>h</em></strong> &isin; {<strong>1</strong>, ..., <strong>150</strong>}.
            Here, the number of points is set <strong>specifically for each position</strong>, which makes it possible to represent the function as a table for this interval:
        </p>

        <div class="dll-table-wrap">
            <table class="dll-table dll-guide-table">
                <thead>
                    <tr>
                        <th><em>h</em></th><th>P(h)</th>
                        <th><em>h</em></th><th>P(h)</th>
                        <th><em>h</em></th><th>P(h)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php for ($r = 1; $r <= 10; $r++): ?>
                        <tr>
                            <td><em><?= $r ?></em></td><td><strong><?= $top30Points[$r] ?></strong></td>
                            <td><em><?= $r + 10 ?></em></td><td><strong><?= $top30Points[$r + 10] ?></strong></td>
                            <td><em><?= $r + 20 ?></em></td><td><strong><?= $top30Points[$r + 20] ?></strong></td>
                        </tr>
                    <?php endfor; ?>
                </tbody>
            </table>
        </div>
        <p class="dll-guide-note" style="margin-top: 8px;"><em>* Full values for positions #1&ndash;#150 are defined by the formula below.</em></p>

        <p>
            It is easy to see that this interval of positions <strong>is further divided into smaller ones</strong> <em>h</em> &isin; {<em>U</em>, ..., <em>L</em>},
            within which, <em>as the position h increases</em>, there is <strong>a linear decrease in the function</strong> (N times a certain constant C).
            Therefore, to transform the tabular representation into <strong>an analytical one</strong>, it is necessary and sufficient to substitute <strong>the corresponding values</strong>
            into this formula and then reduce it <em>(these steps will be omitted)</em>:
        </p>

        <div class="dll-math-block">
            <div class="dll-math-expr">
                <em>P<sub>max</sub></em> &minus; <em>C</em>
                <span class="dll-math-ceil">
                    <span class="dll-math-frac">
                        <span class="dll-math-num"><em>N</em>(<em>h</em> &minus; <em>U</em>)</span>
                        <span class="dll-math-den"><em>L</em> &minus; <em>U</em></span>
                    </span>
                </span>
            </div>
        </div>

        <p>Thus,</p>
        <div class="dll-math-block">
            <div class="dll-math-system">
                <span class="dll-math-lhs"><strong><em>P(h)</em></strong> =</span>
                <span class="dll-math-brace" aria-hidden="true"><?= $braceSvg ?></span>
                <div class="dll-math-cases">
                    <div><strong>1040 &minus; 40<em>h</em></strong>, 1 &le; <em>h</em> &le; 8</div>
                    <div><strong>1200 &minus; 60<em>h</em></strong>, 8 &lt; <em>h</em> &le; 10</div>
                    <div><strong>800 &minus; 20<em>h</em></strong>, 10 &lt; <em>h</em> &le; 20</div>
                    <div><strong>480 &minus; 4<em>h</em></strong>, 20 &lt; <em>h</em> &le; 50</div>
                    <div><strong>480 &minus; 8<em>h</em></strong>, 50 &lt; <em>h</em> &le; 75</div>
                    <div><strong>155 &minus; <em>h</em></strong>, 75 &lt; <em>h</em> &le; 150</div>
                </div>
            </div>
        </div>
        <p>Thus, the function <em>P(h)</em> is defined on the interval of positions <strong><em>h</em></strong> &isin; {<strong>1</strong>, ..., <strong>150</strong>}.</p>

        <h5>#151 &ndash; 250:</h5>
        <p>
            Let's consider <strong>the interval of positions <em>h</em></strong> &isin; {<strong>151</strong>, ..., <strong>250</strong>}.
            Here, the number of points is also set <strong>specifically for each position</strong>, which makes it possible to represent the function as a table on this interval.
            However, in this case, <em>for several consecutive positions</em>, the values of the function <strong>will be the same</strong>,
            so for brevity, instead of positions, the corresponding intervals are given in the table:
        </p>

        <div class="dll-table-wrap">
            <table class="dll-table dll-guide-table">
                <thead>
                    <tr>
                        <th><em>h</em></th><th>P(h)</th>
                        <th><em>h</em></th><th>P(h)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($mid151to250 as $pair): ?>
                        <tr>
                            <td><em><?= e($pair[0]) ?></em></td><td><strong><?= e($pair[1]) ?></strong></td>
                            <td><em><?= e($pair[2]) ?></em></td><td><strong><?= e($pair[3]) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="dll-guide-note" style="margin-top: 8px;"><em>* The table uses a non-strictly formal notation {a...b} to mean {a, ..., b}.</em></p>

        <p>
            It is easy to see that within this interval of positions, <em>as the position h increases</em>, there is also <strong>a linear decrease in the function</strong>
            (<em>N</em> times by a certain constant <em>C</em>). Therefore, to transform the tabular representation into <strong>an analytical one</strong>,
            the same principle is used as described for #1 &ndash; #150 <em>(the actions themselves will be omitted)</em>. Thus,
        </p>

        <div class="dll-math-block">
            <div class="dll-math-expr">
                <strong><em>P(h)</em></strong> = 5 &minus; 0.4
                <span class="dll-math-ceil">
                    <span class="dll-math-frac">
                        <span class="dll-math-num"><em>h</em> &minus; 150</span>
                        <span class="dll-math-den">10</span>
                    </span>
                </span>, 150 &lt; <em>h</em> &le; 250
            </div>
        </div>
        <p>Thus, the function <em>P(h)</em> is defined on the interval of positions <strong><em>h</em></strong> &isin; {<strong>151</strong>, ..., <strong>250</strong>}.</p>

        <h5>#251+:</h5>
        <p>
            Let's consider <strong>the interval of positions <em>h</em></strong> &isin; {<strong>251</strong>, ..., <strong><em>H</em></strong>}.
            Here, the number of points is not set specifically for each position, but is <strong>floating</strong>,
            <em><strong>depending on the lowest position H on the list</strong></em>, in such a way that the <strong>same</strong> function values are
            <em>for approximately the same number of consecutive positions</em>. Therefore, although a strict tabular representation of the function on this interval remains possible,
            for simplicity and clarity, only <strong>a simplified form</strong> is provided.
        </p>

        <div class="dll-table-wrap">
            <table class="dll-table dll-guide-table dll-guide-table-compact">
                <thead>
                    <tr>
                        <?php for ($c = 0; $c < 5; $c++): ?>
                            <th><em>h</em></th><th><strong>P(h)</strong></th>
                        <?php endfor; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php for ($r = 0; $r < 19; $r++): ?>
                        <tr>
                            <?php for ($c = 0; $c < 5; $c++):
                                $cents = 99 - ($c * 19 + $r);
                                $valStr = rtrim(rtrim(number_format($cents / 100, 2, '.', ''), '0'), '.');
                                $hLabel = '-';
                                if ($c === 0 && $r === 0) {
                                    $hLabel = '{251}';
                                } elseif ($c === 4 && $r === 18) {
                                    $hLabel = '... H';
                                }
                            ?>
                                <td><em><?= e($hLabel) ?></em></td>
                                <td><strong><?= e($valStr) ?></strong></td>
                            <?php endfor; ?>
                        </tr>
                    <?php endfor; ?>
                </tbody>
            </table>
        </div>

        <p style="margin-top: 12px;">
            It is easy to see that within this interval of positions, <em>as the position h increases</em>, there is still <strong>a linear decrease in the function</strong>
            (<em>N</em> times a certain constant <em>C</em>). Therefore, <em><strong>despite the undefined limits of the intervals</strong></em>,
            the same principle described for #1 &ndash; #150 applies to the transformation of the tabular representation into <strong>an analytical one</strong>
            <em>(the actions themselves will be omitted)</em>. Thus,
        </p>

        <div class="dll-math-block">
            <div class="dll-math-expr">
                <strong><em>P(h)</em></strong> = 1 &minus; 0.01
                <span class="dll-math-ceil">
                    <span class="dll-math-frac">
                        <span class="dll-math-num">95(<em>h</em> &minus; 250)</span>
                        <span class="dll-math-den"><em>H</em> &minus; 250</span>
                    </span>
                </span>, 250 &lt; <em>h</em>
            </div>
        </div>
        <p>Thus, the function <em>P(h)</em> is defined on the interval of positions <strong><em>h</em></strong> &isin; {<strong>251</strong>, ..., <strong><em>H</em></strong>}.</p>

        <p><strong>In total,</strong></p>
        <div class="dll-math-block">
            <div class="dll-math-system">
                <span class="dll-math-lhs"><strong><em>P(h)</em></strong> =</span>
                <span class="dll-math-brace" aria-hidden="true"><?= $braceSvg ?></span>
                <div class="dll-math-cases">
                    <div><strong>1040 &minus; 40<em>h</em></strong>, 1 &le; <em>h</em> &le; 8</div>
                    <div><strong>1200 &minus; 60<em>h</em></strong>, 8 &lt; <em>h</em> &le; 10</div>
                    <div><strong>800 &minus; 20<em>h</em></strong>, 10 &lt; <em>h</em> &le; 20</div>
                    <div><strong>480 &minus; 4<em>h</em></strong>, 20 &lt; <em>h</em> &le; 50</div>
                    <div><strong>480 &minus; 8<em>h</em></strong>, 50 &lt; <em>h</em> &le; 75</div>
                    <div><strong>155 &minus; <em>h</em></strong>, 75 &lt; <em>h</em> &le; 150</div>
                    <div>
                        <strong>5 &minus; 0.4</strong>
                        <span class="dll-math-ceil">
                            <span class="dll-math-frac">
                                <span class="dll-math-num"><em>h</em> &minus; 150</span>
                                <span class="dll-math-den">10</span>
                            </span>
                        </span>, 150 &lt; <em>h</em> &le; 250
                    </div>
                    <div>
                        <strong>1 &minus; 0.01</strong>
                        <span class="dll-math-ceil">
                            <span class="dll-math-frac">
                                <span class="dll-math-num">95(<em>h</em> &minus; 250)</span>
                                <span class="dll-math-den"><em>H</em> &minus; 250</span>
                            </span>
                        </span>, 250 &lt; <em>h</em>
                    </div>
                </div>
            </div>
        </div>
        <p>Thus, <strong>the function of points <em>P(h)</em> for levels</strong> is defined.</p>

        <h4>Points for progresses</h4>
        <p>
            <strong>The number of points <em>p</em> for progress</strong> is calculated <em>depending on the position h of a specific level, the achieved percentage c</em>,
            and <strong><em>the minimum acceptable percentage &tau;</em></strong>, which is determined specifically for each level, so the concept
            <strong>of the function <em>p(h, c, &tau;)</em></strong> is immediately introduced. Currently, the function <em>p(h, c, &tau;)</em> is defined in such a way that
            <em>for the percentage c = 100</em> its value is equal to <strong>the total number of points <em>P(h)</em> for the level</strong>,
            and <em>for percentages c &lt; 100</em> it increases linearly <strong>from one quarter of the points <em>P(h)</em></strong>
            <em>for the minimum acceptable percentage &tau;</em> <strong>to half</strong> <em>for the percentage c = 99</em>.
        </p>

        <p><strong>In total,</strong></p>
        <div class="dll-math-block">
            <div class="dll-math-system">
                <span class="dll-math-lhs"><strong><em>p(h, c, &tau;)</em></strong> =</span>
                <span class="dll-math-brace" aria-hidden="true"><?= $braceSvg ?></span>
                <div class="dll-math-cases">
                    <div>
                        <strong>0.25<em>P(h)</em></strong> &middot; (
                        <span class="dll-math-frac">
                            <span class="dll-math-num"><em>c</em> &minus; &tau;</span>
                            <span class="dll-math-den">99 &minus; &tau;</span>
                        </span> + <strong>1</strong>), <em>c</em> &lt; 100
                    </div>
                    <div><strong><em>P(h)</em></strong>, <em>c</em> = 100</div>
                </div>
            </div>
        </div>
        <p>Thus, <strong>the function of points <em>p(h, c, &tau;)</em> for progress</strong> is determined.</p>

        <h4>Determining player's ranking position and its interpretation</h4>
        <p>
            A player's position in the ranking is determined <strong>based on the total number <em>T</em> of points</strong> for all their records (progresses) <strong>taken together</strong>:
        </p>
        <div class="dll-math-block">
            <div class="dll-math-expr">
                <strong><em>T</em></strong> =
                <span class="dll-math-op">
                    <span class="dll-math-op-sym">&Sigma;</span>
                    <span class="dll-math-op-sub"><em>i</em></span>
                </span>
                <em>p(h<sub>i</sub>, c<sub>i</sub>, &tau;<sub>i</sub>)</em>
            </div>
        </div>
        <p>
            <strong>The player ranking</strong> is compiled <strong>in descending order of the total number <em>T</em> of points</strong> and is currently interpreted as
            <strong>the top players by skill</strong> according to the list from highest to lowest.
        </p>
        <p>
            This is easily demonstrated by the fact that <strong>over 96% of all points</strong> on the list are awarded to players for records in <strong>the top 250 levels</strong>,
            <strong>over 95%</strong> for <strong>the top 150</strong>, <strong>over 85%</strong> for <strong>the top 75</strong>, and <strong>over 72%</strong> for <strong>the top 50</strong>.
            This distribution results in <strong>a significant bias</strong> towards <em>the quality of players' achievements</em>, which determines their skill according to the list.
        </p>

        <?php if (!empty($scoringTable)): ?>
            <div class="dll-guide-callout" id="scoring" style="margin-top: 22px;">
                <div class="dll-guide-callout-title"><?= icon('chart', 17) ?><span><?= e(__('guidelines.scoring_title')) ?></span></div>
                <p class="dll-guide-note" style="margin-bottom: 10px;"><?= e(__('guidelines.scoring_live_note')) ?></p>
                <div class="dll-table-wrap" style="margin-top: 0;">
                    <table class="dll-table">
                        <thead>
                            <tr>
                                <th><?= e(__('guidelines.scoring_col_range')) ?></th>
                                <th><?= e(__('guidelines.scoring_col_100')) ?></th>
                                <th><?= e(__('guidelines.scoring_col_listpct')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($scoringTable as $row): ?>
                                <tr>
                                    <td><strong><?= e((string) $row['label']) ?></strong></td>
                                    <td style="color: var(--accent); font-weight: 700;"><?= e(number_format((float) $row['full'], 2)) ?></td>
                                    <td class="dll-muted">
                                        <?= $row['list_pct'] !== null ? e(number_format((float) $row['list_pct'], 2)) : e(__('list.only_100')) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- 5. Content Policy -->
<section class="dll-card dll-guide-section dll-guide-prose" id="content-policy">
    <h2 class="dll-guide-section-head"><?= icon('shield', 22) ?><span>Content policy</span></h2>

    <div id="content-overview">
        <p>
            This section of the guidelines contains information about <strong>the list's policy regarding the placement, storage, and removal of content</strong>,
            including <strong>records</strong>, proof of their legitimacy, as well as <strong>levels and thumbnails</strong>.
        </p>
        <p>
            First of all, the concept of <strong>the game's competitive scene</strong> is introduced as <em>a metaphorical space in which players <strong>compete with each other</strong></em>.
            The entire policy of the list regarding content is built with the aim <strong>of reflecting, as much as possible</strong>, <em><strong>without neglecting property rights</strong></em>,
            the objective state of the competitive scene. This is <strong>the main principle</strong> that guides the list staff when making decisions regarding content on the site.
        </p>
    </div>

    <div class="dll-guide-subsection" id="content-records">
        <h3>List records</h3>
        <p>
            <strong>Until reviewed by list staff, a player's records are considered the property of the player</strong> and <strong><em>can be deleted by the player directly from their personal profile</em></strong>.
            This is especially useful when a player <em>has mistakenly submitted a record with the wrong link</em> or <em>forgotten to attach additional proof</em> requested by list staff.
        </p>
        <p>
            <strong>Once a record is accepted, ownership is transferred to the list staff</strong> and they decide <strong>not to delete records at the player's request</strong>.
            The only exceptions are when <em>a player <strong>is proven to be cheating</strong></em>, or when <em>proof of legitimacy <strong>is unavailable</strong> due to suspicion of cheating</em>,
            or if <em>the account is <strong>a bypass</strong></em>.
        </p>
        <p>
            <strong>Proof of the legitimacy of a record</strong>, whether it is <em>a video recording of the record attempt</em> posted on a video hosting site or <em>the unedited raw footage file</em>
            uploaded to a cloud storage, <strong>is always considered as the property of the player</strong> and <strong><em>can be freely deleted by them</em></strong>.
            However, it should be understood that in the future, during a possible review, <strong>records may be rejected</strong> due to <em><strong>the unavailability of proof</strong></em>.
            It is also possible <strong>to replace the video recording of the record attempt</strong> in case <em>of <strong>reposting</strong> it to another link</em>
            or <em><strong>rebeating</strong> the level as a whole</em>, but only <strong>after the record has been reviewed again by list staff</strong>.
        </p>
        <p>
            In addition, guided by the main principle (see above), <strong>records of players from the top-200</strong> according to major community lists such as <strong>Pointercrate</strong>
            <strong>may be added without their knowledge</strong> if the legitimacy of these records has been proven in one way or another.
            <em><strong>If a player has not previously registered on the list</strong>, but a record has been added to their nickname</em>,
            <strong>the site automatically creates an account for them in order to retain the right to that nickname for its current owner</strong>.
            <strong>Only the player themselves</strong> can access this account <strong>by contacting the list staff</strong> and confirming their identity.
        </p>
    </div>

    <div class="dll-guide-subsection" id="content-levels">
        <h3>Levels and thumbnails</h3>
        <p>
            <strong>Levels published on the game's official server are considered the property of the game developer</strong>, and therefore the list staff has decided
            <strong>not to remove levels from the list at the request of the creators</strong>. The only exceptions are cases where a level
            <em><strong>is removed directly from the game servers</strong></em>, or if it <em><strong>no longer meets</strong> the selection criteria</em>,
            for example, as a result of an update without verification.
        </p>
        <p>
            <strong>Thumbnails</strong> are selected from those <em><strong>that are publicly available</strong></em>, at the discretion of the List Moderators.
            <strong>The copyright remains with their creators</strong>, so they <strong>can be replaced upon request</strong> if <strong>the copyright holder</strong> so desires.
        </p>
    </div>
</section>

<!-- 6. Technical Support -->
<section class="dll-card dll-guide-section dll-guide-prose" id="support">
    <h2 class="dll-guide-section-head"><?= icon('settings', 22) ?><span>Technical support</span></h2>

    <div id="support-overview">
        <p>
            This section of the guidelines contains information about <strong>technical support for the site</strong>, including
            <em><strong>the roles and areas of responsibility</strong></em> <strong>of the list staff</strong>, as well as <strong>ethical standards</strong>
            that <strong>list staff must adhere to</strong> when interacting with the community and responding to player inquiries.
        </p>
    </div>

    <div class="dll-guide-subsection" id="support-roles">
        <h3>Staff roles and their areas of responsibility</h3>
        <p>List staff members are assigned the <strong>following roles</strong>:</p>

        <div class="dll-guide-roles">
            <div class="dll-guide-role-card">
                <p><strong>1. List Helper:</strong></p>
                <ul style="margin-bottom: 0;">
                    <li><span class="dll-guide-primary-duty">Reviewing records</span>.</li>
                </ul>
            </div>

            <div class="dll-guide-role-card">
                <p><strong>2. List Moderator:</strong></p>
                <ul style="margin-bottom: 0;">
                    <li>Reviewing records;</li>
                    <li><span class="dll-guide-primary-duty">Determining level positions</span>;</li>
                    <li><span class="dll-guide-primary-duty">Personalizing player profiles</span>.</li>
                </ul>
            </div>

            <div class="dll-guide-role-card">
                <p><strong>3. Elder List Moderator:</strong></p>
                <ul style="margin-bottom: 0;">
                    <li>Reviewing records;</li>
                    <li>Determining level positions;</li>
                    <li>
                        <span class="dll-guide-primary-duty">Managing one of the list's sectors of work</span>:
                        <ul>
                            <li><strong>Reviewing records</strong>;</li>
                            <li>
                                <strong>Determining level positions:</strong>
                                <ul>
                                    <li><strong>Main &amp; Extended List</strong> (#1 &ndash; #75 &amp; #76 &ndash; #150);</li>
                                    <li><strong>Advanced &amp; Unbounded List</strong> (#151 &ndash; #300 &amp; #301+).</li>
                                </ul>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>

            <div class="dll-guide-role-card">
                <p><strong>4. List Leader:</strong></p>
                <ul style="margin-bottom: 0;">
                    <li><span class="dll-guide-primary-duty">Overall management of the list and its staff team</span>.</li>
                </ul>
            </div>
        </div>

        <p>
            The primary (main) activity of staff members with this role is indicated in <span class="dll-guide-primary-duty">bold underlined font</span>.
            <strong>If the most important thing is to get the best answer</strong> to a question, it is better to write to those whose activity overlaps with the indicated type of activity.
        </p>
    </div>

    <div class="dll-guide-subsection" id="support-ethics">
        <h3>Ethical standards of list staff</h3>
        <p>
            Since the members of the list staff are <strong>representatives of the project</strong>, there are <strong>strict rules</strong> regarding their behavior:
        </p>
        <ul>
            <li><strong>It is prohibited to neglect one's duties without a valid reason;</strong></li>
            <li><strong>It is prohibited to abuse authority for personal gain or the gain of others;</strong></li>
            <li><strong>It is prohibited to cause any harm directly to the list itself, as well as to similar projects;</strong></li>
            <li><strong>It is prohibited to display any hostility or intolerance towards anyone or anything in public places and private discussions;</strong></li>
            <li><strong>It is prohibited to disclose the personal information of players entrusted to list staff by <em>providing additional proof of the legitimacy of the record, personal conversation with a staff member</em>, or any other means.</strong></li>
        </ul>
        <p>
            <strong>If any of the above points are violated, the player may report this</strong> to an Elder Moderator or directly to the List Leader.
        </p>
        <p>
            <strong>In response to compliance with these rules</strong>, players are <strong>also asked to show respect and tolerance towards the list staff</strong> —
            any kind <em>of insults</em> or <em>provocations</em> may result in <strong>a justified refusal by the staff member to respond to the player's requests</strong>,
            <strong>and they have the right to do so</strong>.
        </p>
    </div>
</section>

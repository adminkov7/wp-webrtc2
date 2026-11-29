=== WP-WebRTC2 ===

Plugin Name: WP-WebRTC2
Tags: chat, videochat, webrtc
Author: Oleg Klenitsky <klenitskiy.oleg@mail.ru>
Author URI: https://adminkov.bcr.by/
Contributors: adminkov
Requires PHP: 8.0
Tested up to: 7.1
Stable tag: 2.0.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html
Initiation:	Dedicated to granddaughter Arina Akrushko

Free video chat for registered site users.

== Description ==

**WP-WebRTC2** is a self-contained, peer-to-peer (P2P) video conferencing and real-time collaboration suite engineered natively for WordPress—eliminating the need for external Node.js signaling servers or paid SaaS subscriptions.

Designed for registered site users with no artificial limits on concurrent conversation pairs, the plugin handles video calls, screen sharing, file transfers, and interactive whiteboarding directly between browsers.

[Live Demo on Home Page](https://adminkov.bcr.by/contact/) | [WP-WebRTC2 Developer API Documentation](https://adminkov.bcr.by/doc/webrtc2_doc/index.html)

= Architecture & Engineering Highlights =

* **Zero External Signaling Infrastructure:** The entire WebRTC signaling lifecycle (`WebRTC2_Core`) runs natively inside WordPress using lightweight PHP modules and Server-Sent Events (`webrtc2-sse.php`) to exchange SDP offers, answers, and ICE candidates asynchronously.
* **Built-in RFC-Compliant STUN Client:** Features a custom PHP STUN client (`WebRTC2_Stun_Client`, compliant with **RFC 5389 / RFC 3489**) that automatically benchmarks public STUN servers by latency and timezone to ensure reliable P2P NAT traversal.
* **True Peer-to-Peer Media & Collaboration:** Audio, video, screen sharing, and file transfers flow directly between participants—minimizing server bandwidth load.
* **Interactive Drawing Board:** Built-in shared canvas supporting real-time geometric shapes and mathematical formulas for online tutoring and technical collaboration.
* **Local Conversation Recording:** Record both participants' video streams and text chat history simultaneously into a single local `.webm` file.
* **Offline Messaging with Auto-Cleanup:** Registered users can leave messages for offline contacts; once the recipient opens the chat page, messages are delivered and automatically purged from the database.
* **Clean, Dependency-Free PHP 8+ Codebase:** Refactored to WordPress Coding Standards (WPCS) with modular vanilla JavaScript and zero external Composer/npm bloat.

= Compatibility & Ecosystem =

* **Supported Browsers:** Google Chrome, Mozilla Firefox, Microsoft Edge, Opera, and Yandex Browser.
* **Cross-Platform Clients:** Supports Android mobile browsers as well as standalone desktop client applications (Windows system tray utility, Linux, Android) for direct workstation-to-workstation calls.

**User Manuals:** [CN](https://adminkov.bcr.by/wp-content/plugins/wp-webrtc2/doc/doc_cn/webrtc2_cn.html) | [DE](https://adminkov.bcr.by/wp-content/plugins/wp-webrtc2/doc/doc_de/webrtc2_de.html) | [EN](https://adminkov.bcr.by/wp-content/plugins/wp-webrtc2/doc/doc_en/webrtc2_en.html) | [FR](https://adminkov.bcr.by/wp-content/plugins/wp-webrtc2/doc/doc_fr/webrtc2_fr.html) | [IT](https://adminkov.bcr.by/wp-content/plugins/wp-webrtc2/doc/doc_it/webrtc2_it.html) | [RU](https://adminkov.bcr.by/wp-content/plugins/wp-webrtc2/doc/doc_ru/webrtc2_ru.html)

**Developer Contact:** `klenitskiy.oleg@mail.ru`

= Additionally =

A standalone client application **WP-WebRTC2** has been developed for desktop workstations (Windows system tray utility, Linux, and Android), providing direct video communication for two registered visitors of the site where the plugin is installed.

[Download & Info: Client WP-WebRTC2 (Win, Linux, Android)](https://adminkov.bcr.by/support/)

== Installation ==

1. Download the plugin from the WordPress repository and activate it.
2. Go to the plugin Settings section.
3. Parameter <strong>WHO-IS service:</strong>
-set value: IP-API
4. Parameter <strong>STUN server:</strong>
-leave the field blank.
5. Parameters <strong>TURN server:</strong>
-get data from provider TURN server.
6. Click the button Save.
7. Wait 5min. until the plugin fills in the empty fields of the Servers table.
8. Insert a short code - <strong>[webrtc2]</strong> on any page to display video-chat.<br>

<strong>Note:</strong> If this plugin was previously installed, it is recommended to deactivate and remove the previous plugin installation and then download and activate the new plugin installation.

== Screenshots ==

1. General view of the video-chat plugin.
2. Call statistics in admin panel.
3. Stun servers in admin panel.
4. Interactive drawing board.

== Changelog ==

= 1.0.0 =
* First publication of the plugin.

= 1.0.1 =
* Tested up to: WordPress 5.3.

= 1.0.2 =
* Tested up to: WordPress 5.4.

= 1.1.0 =
* An experimental signaling algorithm has been developed that increases the likelihood of peer-to-peer connections in congested networks or not sufficient RAM on users' computers. Further development of this version (1.1 ...) will go in this direction.

= 1.2.0 =
* Improved video recording. The screens of two communication participants and text messaging are recorded in one .webm file.

= 1.2.1 =
* Refactoring code. Removed code fragment (ice restart).

= 1.3.0 =
* Added: webrtc2-processor.js (because ScriptProcessorNode is deprecated).
* Added: webrtc2-rest-api.php (for future development).

= 1.4.0 =
* The end user can create his own list of contacts in the Profile.
* Support for video communication from Android mobile devices.
* Remove support webrtc2-rest-api.php

= 1.5.0 =
* Using a midi-keyboard (virtual) and synthesizer.

= 1.6.0 =
* Remove support midi-keyboard (virtual) and synthesizer.
* Creating a table of user call statistics in the admin panel.

= 1.7.0 =
* Automatic health check of stun servers.

= 1.7.1 =
* Responsive design.

= 1.7.2 =
* Added interactive drawing board. Drawing geometric shapes and formulas.

= 1.7.3 =
* Correct graphic charts.

= 1.7.4 =
* Using email in a video chat user profile.

= 2.0.0 =
* Code refactoring according to WordPress Coding Standards (WPCS) and PHP 8+ compatibility.

== Frequently Asked Questions ==

= Do I need to install additional software for this plugin to provide video chat? =
The WP-WebRTC2 plugin does not require additional software. Signaling server functions are provided by the plugin itself. PHP signaling modules are located in the subfolder of the plugin: wp-webrtc2/includes/ The signaling exchange data is stored in the:<br>
get_option( 'webrtc2_users_online' );<br>
get_option( 'webrtc2_users_guests' );<br>
get_option( 'webrtc2_ice_candidates' );<br>
get_option( 'webrtc2_sdp_offer' );<br>
get_option( 'webrtc2_sdp_answer' );<br>
get_option( 'webrtc2_autoresponder' );<br>

= Does the choice of the Stun server in the plugin settings affect the speed of establishing a video chat? =
The site administrator can enter one Stun server value in the plugin settings. The recommended list is located  on the settings page and is optional. If this field is left blank, the plugin will automatically select the optimal Stun server for the video chat user. The selection criteria are: the common time zone of the Stun server and the video user, and the minimum time delay of the Stun server.

= What should a registered user do if an unfamiliar and unwanted, other registered user calls him? =
To avoid unwanted conversation with another registered user - click on your username - you will be taken to your profile. Then, at the very bottom, create your contact list with registered users. Click - Update Profile button. You will only receive calls from the created list of registered users.

= Rows with the value failed appear periodically in the Stun servers table. What to do with these lines? =
1. You can mark these lines with a checkmark and run the "Bulk action -> update" command. The "Response" field will be labeled "manually".
2. You can leave everything as is. The plugin itself, according to its own schedule, which can be seen in the "Graph" window pop-up, will check the health of Stun servers and put the "auto" mark in the "Response" field.
3. If for a long time (1-2 weeks) some Stun server definitely failed, you can delete it from the Stun servers table using the "Bulk action -> delete" command.

= How to replace an existing video chat poster with a different image? =
Select a suitable image for the theme of your site and put it in the directory: ...\wp-content\plugins\wp-webrtc2\images with the name poster (png/gif)

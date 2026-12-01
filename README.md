# WP-WebRTC2

![WordPress Plugin Version](https://img.shields.io/badge/Version-2.0.0-blue)
![PHP Version](https://img.shields.io/badge/PHP-8.0%2B-777BB4)
![License](https://img.shields.io/badge/License-GPLv2-green)

**WP-WebRTC2** is a self-contained, peer-to-peer (P2P) video conferencing and real-time collaboration suite engineered natively for WordPress—eliminating the need for external Node.js signaling servers or paid SaaS subscriptions.

🎥 **[Live Demo](https://adminkov.bcr.by/contact/)** | ⚙️ **[Developer API Reference](https://adminkov.bcr.by/doc/webrtc2_doc/index.html)** | 📦 **[WordPress.org Plugin Page](https://wordpress.org/plugins/wp-webrtc2/)**

---
## Screenshots

![Main Interface](images/screenshot-1.png)

---

## Architecture & Engineering Highlights

* **Zero External Signaling Infrastructure:** The entire WebRTC signaling lifecycle (`WebRTC2_Core`) runs natively inside WordPress using lightweight PHP modules and Server-Sent Events (`webrtc2-sse.php`) to exchange SDP offers, answers, and ICE candidates asynchronously.
* **Built-in RFC-Compliant STUN Client:** Features a custom PHP STUN client (`WebRTC2_Stun_Client`, compliant with **RFC 5389 / RFC 3489**) that automatically benchmarks public STUN servers by latency and timezone to ensure reliable P2P NAT traversal.
* **True Peer-to-Peer Media & Collaboration:** Audio, video, screen sharing, and file transfers flow directly between participants—minimizing server bandwidth load.
* **Interactive Drawing Board:** Built-in shared canvas supporting real-time geometric shapes and mathematical formulas for online tutoring and technical collaboration.
* **Local Conversation Recording:** Record both participants' video streams and text chat history simultaneously into a single local `.webm` file.
* **Offline Messaging with Auto-Cleanup:** Registered users can leave messages for offline contacts; once the recipient opens the chat page, messages are delivered and automatically purged from the database.
* **Clean, Dependency-Free PHP 8+ Codebase:** Refactored to WordPress Coding Standards (WPCS) with modular vanilla JavaScript and zero external Composer/npm bloat.

## Compatibility & Ecosystem

* **Supported Browsers:** Google Chrome, Mozilla Firefox, Microsoft Edge, Opera, and Yandex Browser.
* **Cross-Platform Clients:** Supports Android mobile browsers as well as standalone desktop client applications (Windows system tray utility, Linux, Android).
* **User Manuals:** [CN](https://adminkov.bcr.by/wp-content/plugins/wp-webrtc2/doc/doc_cn/webrtc2_cn.html) | [DE](https://adminkov.bcr.by/wp-content/plugins/wp-webrtc2/doc/doc_de/webrtc2_de.html) | [EN](https://adminkov.bcr.by/wp-content/plugins/wp-webrtc2/doc/doc_en/webrtc2_en.html) | [FR](https://adminkov.bcr.by/wp-content/plugins/wp-webrtc2/doc/doc_fr/webrtc2_fr.html) | [IT](https://adminkov.bcr.by/wp-content/plugins/wp-webrtc2/doc/doc_it/webrtc2_it.html) | [RU](https://adminkov.bcr.by/wp-content/plugins/wp-webrtc2/doc/doc_ru/webrtc2_ru.html)

## Support & Author

* **Author:** Oleg Klenitsky ([https://adminkov.bcr.by](https://adminkov.bcr.by))
* **Support & Clients:** [https://adminkov.bcr.by/support/](https://adminkov.bcr.by/support/)
* **Contact:** `klenitskiy.oleg@mail.ru`

/**
 * @description Exchange SDP between chat members using Vanilla ICE.
 * @category webrtc2-sign.js
 * @package  js
 * @author   Oleg Klenitsky <klenitskiy.oleg@mail.ru>
 * @version  2.0.0
 * @license  GPLv2 or later
 */

/*jshint esversion: 6 */

"use strict";

/**
 * @description Wait until ICE gathering completes so all candidates are embedded into localDescription.sdp.
 * @param {RTCPeerConnection} pc        PeerConnection instance.
 * @param {number}            timeoutMs Maximum wait time in milliseconds.
 * @return {Promise<void>}
 */
function webrtc2_waitIceGathering(pc, timeoutMs = 3000) {
  if (!pc || pc.iceGatheringState === "complete") {
    return Promise.resolve();
  }
  return new Promise(resolve => {
    const timer = setTimeout(() => {
      pc.removeEventListener("icegatheringstatechange", checkState);
      resolve();
    }, timeoutMs);

    function checkState() {
      if (pc.iceGatheringState === "complete") {
        clearTimeout(timer);
        pc.removeEventListener("icegatheringstatechange", checkState);
        resolve();
      }
    }

    pc.addEventListener("icegatheringstatechange", checkState);
  });
}

/**
 * @description Extract a=candidate lines from remote SDP to display them in the dump table.
 * @param {string} sdp Remote SDP string.
 */
function webrtc2_renderRemoteCandidatesFromSdp(sdp) {
  if (!sdp) return;
  let lines = sdp.split(/\r?\n/);
  let candidates = [];
  let seen = new Set();

  for (let line of lines) {
    if (line.indexOf("a=candidate:") === 0) {
      let candStr = line.slice(2); // "candidate:..."
      if (!seen.has(candStr)) {
        seen.add(candStr);
        candidates.push({ candidate: candStr });
      }
    }
  }
  if (candidates.length > 0) {
    webrtc2_ice_remote(candidates);
  }
}

/**
 * @description Send stop of video-chat to server.
 */
function webrtc2_chat_stop() {
  if (webrtc2_dataChannel && "open" == webrtc2_dataChannel.readyState) {
    webrtc2_dataChannel.send(JSON.stringify({ "name": "cmd", "text": "stop_chat" }));
  }
  if (webrtc2_pc) {
    let webrtc2_guestId = sessionStorage.getItem("webrtc2_guestId");
    let fld_chat = document.getElementById("fld_chat");
    let result = "";
    fld_chat.childNodes.forEach(msg => {
      if ("LABEL" === msg.nodeName) {
        result = result + msg.textContent + "<br>";
      }
    });
    let params = "webrtc2_hostId=" + encodeURIComponent(webrtc2_hostId) +
      "&webrtc2_guestId=" + encodeURIComponent(webrtc2_guestId) +
      "&fld_chat=" + encodeURIComponent(result) +
      "&webrtc2_cmd=cmd0" +
      "&action=sign" +
      "&nonce=" + encodeURIComponent(webrtc2_nonce);

    let curr_time = new Date();
    let log_time  = "[" + curr_time.toLocaleTimeString([], { hour12: false }) + "]";
    console.log(`%c${log_time} client: Send stop of video-chat of ${webrtc2_hostId} to server.`, `color:blue`);

    webrtc2_makeRequest(params)
      .then(msg => {
        console.log(`%c${msg}`, `color:green`);
        if (webrtc2_dataChannel) {
          webrtc2_dataChannel.close();
        }
        if (webrtc2_statChannel) {
          webrtc2_statChannel.close();
        }
        if (webrtc2_ctxChannel) {
          webrtc2_ctxChannel.close();
        }
      });
  }
}

/**
 * @description Send list name of guests to server.
 * @param {string} webrtc2_guestId Guest user login.
 */
function webrtc2_send_guestId(webrtc2_guestId) {
  if ("no_name" !== webrtc2_hostId) {
    let params = "webrtc2_hostId=" + encodeURIComponent(webrtc2_hostId) +
      "&webrtc2_guestId=" + encodeURIComponent(webrtc2_guestId) +
      "&webrtc2_cmd=cmd1" +
      "&action=sign" +
      "&nonce=" + encodeURIComponent(webrtc2_nonce);

    let curr_time = new Date();
    let log_time  = "[" + curr_time.toLocaleTimeString([], { hour12: false }) + "]";
    console.log(`%c${log_time} client: Send current guest list of ${webrtc2_hostId} to server.`, `color:blue`);

    webrtc2_makeRequest(params)
      .then(msg => console.log(`%c${msg}`, `color:green`));
  }
}

/**
 * @description Send message of webrtc2_hostId to autoresponder on server.
 * @param {string} message Message to send to autoresponder.
 */
function webrtc2_autoresponder_send(message) {
  let webrtc2_guestId = sessionStorage.getItem("webrtc2_guestId");
  if ("no_name" !== webrtc2_hostId) {
    let params = "webrtc2_hostId=" + encodeURIComponent(webrtc2_hostId) +
      "&webrtc2_guestId=" + encodeURIComponent(webrtc2_guestId) +
      "&webrtc2_msg=" + encodeURIComponent(message) +
      "&webrtc2_cmd=cmd2" +
      "&action=sign" +
      "&nonce=" + encodeURIComponent(webrtc2_nonce);

    let curr_time = new Date();
    let log_time  = "[" + curr_time.toLocaleTimeString([], { hour12: false }) + "]";
    console.log(`%c${log_time} client: Send msg to autoresponder: from ${webrtc2_hostId} to ${webrtc2_guestId}`, `color:blue`);

    webrtc2_makeRequest(params)
      .then(msg => console.log(`%c${msg}`, `color:green`));
  }
}

/**
 * @description Receive messages for webrtc2_hostId from autoresponder on server.
 * @return {Promise<string>} Message.
 */
async function webrtc2_autoresponder_receive() {
  if ("no_name" !== webrtc2_hostId) {
    let params = "webrtc2_hostId=" + encodeURIComponent(webrtc2_hostId) +
      "&webrtc2_cmd=cmd3" +
      "&action=sign" +
      "&nonce=" + encodeURIComponent(webrtc2_nonce);

    let msg = await webrtc2_makeRequest(params);
    if (msg) {
      let curr_time = new Date();
      let log_time  = "[" + curr_time.toLocaleTimeString([], { hour12: false }) + "]";
      console.log(`%c${log_time} client: Receive messages from autoresponder: for ${webrtc2_hostId}`, `color:blue`);
      return msg;
    }
  }
}

/**
 * @description Send SDP of webrtc2_hostId to server (with proper URI encoding).
 * @param {string} sdp  SDP JSON string.
 * @param {string} type Offer or Answer.
 */
function webrtc2_send_sdp(sdp, type) {
  let params = "webrtc2_hostId=" + encodeURIComponent(webrtc2_hostId) +
    "&webrtc2_sdp=" + encodeURIComponent(sdp) +
    "&webrtc2_type_sdp=" + encodeURIComponent(type) +
    "&webrtc2_cmd=cmd6" +
    "&action=sign" +
    "&nonce=" + encodeURIComponent(webrtc2_nonce);

  let curr_time = new Date();
  let log_time  = "[" + curr_time.toLocaleTimeString([], { hour12: false }) + "]";
  console.log(`%c${log_time} client: Send ${type} of ${webrtc2_hostId} to server.`, `color:blue`);

  webrtc2_makeRequest(params)
    .then(msg => console.log(`%c${msg}`, `color:green`));
}

/**
 * @description Receive SDP from server.
 * @param {string} webrtc2_type_sdp Offer or Answer.
 * @return {Promise<object>} Parsed SDP object.
 */
async function webrtc2_receive_sdp(webrtc2_type_sdp) {
  let webrtc2_guestId = sessionStorage.getItem("webrtc2_guestId");
  let params = "webrtc2_guestId=" + encodeURIComponent(webrtc2_guestId) +
    "&webrtc2_type_sdp=" + encodeURIComponent(webrtc2_type_sdp) +
    "&webrtc2_cmd=cmd7" +
    "&action=sign" +
    "&nonce=" + encodeURIComponent(webrtc2_nonce);

  let msg = await webrtc2_makeRequest(params);
  if (msg) {
    let curr_time = new Date();
    let log_time  = "[" + curr_time.toLocaleTimeString([], { hour12: false }) + "]";
    console.log(`%c${log_time} client: Receive from server ${webrtc2_type_sdp} of ${webrtc2_guestId}`, `color:blue`);
    return JSON.parse(msg);
  }
}

/**
 * @description Send call_stat of videochat to server.
 * @param {string} state start or stop.
 */
function webrtc2_call_stat(state) {
  let webrtc2_guestId   = sessionStorage.getItem("webrtc2_guestId");
  let webrtc2_initiator = sessionStorage.getItem("webrtc2_initiator");

  if (webrtc2_pc && "new" !== webrtc2_pc.iceConnectionState) {
    let agentInfo = detect.parse(navigator.userAgent);
    let browser = "";

    if (!agentInfo.browser.major) {
      browser = agentInfo.browser.family;
    } else {
      browser = agentInfo.browser.family + " version " +
        agentInfo.browser.major + "." +
        agentInfo.browser.minor + "." +
        agentInfo.browser.patch;
    }

    let params = "webrtc2_hostId=" + encodeURIComponent(webrtc2_hostId) +
      "&webrtc2_guestId=" + encodeURIComponent(webrtc2_guestId) +
      "&initiator=" + encodeURIComponent(webrtc2_initiator) +
      "&state=" + encodeURIComponent(state) +
      "&browser=" + encodeURIComponent(browser) +
      "&webrtc2_cmd=cmd8" +
      "&action=sign" +
      "&nonce=" + encodeURIComponent(webrtc2_nonce);

    let curr_time = new Date();
    let log_time  = "[" + curr_time.toLocaleTimeString([], { hour12: false }) + "]";
    console.log(`%c${log_time} client: Send call_stat signal of videochat (${webrtc2_hostId}) to server.`, `color:blue`);

    webrtc2_makeRequest(params)
      .then(msg => console.log(`%c${msg}`, `color:green`));
  }
}

/**
 * @description Set session ID for initiator of chat and clear stale peer SDP/ICE on server.
 */
function webrtc2_set_session() {
  let webrtc2_guestId = sessionStorage.getItem("webrtc2_guestId") || "";
  let params = "webrtc2_hostId=" + encodeURIComponent(webrtc2_hostId) +
    "&webrtc2_guestId=" + encodeURIComponent(webrtc2_guestId) +
    "&webrtc2_cmd=cmd9" +
    "&action=sign" +
    "&nonce=" + encodeURIComponent(webrtc2_nonce);

  let curr_time = new Date();
  let log_time  = "[" + curr_time.toLocaleTimeString([], { hour12: false }) + "]";
  console.log(`%c${log_time} client: Set session ID of ${webrtc2_hostId} to server`, `color:blue`);

  webrtc2_makeRequest(params)
    .then(msg => console.log(`%c${msg}`, `color:green`));
}

/**
 * @description Peer to Peer video-chat using Vanilla ICE (all candidates embedded in SDP).
 */
function webrtc2_chat_init() {
  let webrtc2_guestId = sessionStorage.getItem("webrtc2_guestId");
  let timer_receive_answer = null;
  let timer_receive_offer = null;

  let isPollingAnswer = false;
  let isPollingOffer = false;
  let answerProcessed = false;
  let offerProcessed = false;

  if ("true" === sessionStorage.getItem("webrtc2_initiator")) {
    webrtc2_statChannel = webrtc2_pc.createDataChannel("statChannel", { protocol: "json" });
    webrtc2_statChannel.binaryType = "arraybuffer";
    webrtc2_datachannel_stat();

    webrtc2_dataChannel = webrtc2_pc.createDataChannel("dataChannel", { protocol: "json/arraybuffer" });
    webrtc2_dataChannel.binaryType = "arraybuffer";
    webrtc2_datachannel_data();

    webrtc2_ctxChannel = webrtc2_pc.createDataChannel("ctxChannel", { protocol: "json" });
    webrtc2_ctxChannel.binaryType = "arraybuffer";
    webrtc2_datachannel_ctx();

    webrtc2_pc.createOffer(webrtc2_offerOptions)
      .then(offer => {
        offer.sdp = webrtc2_chk_ufrag_pwd(webrtc2_hostId, "Offer", offer.sdp);
        offer.sdp = webrtc2_setMediaBitrates(webrtc2_hostId, "Offer", offer.sdp);
        return webrtc2_pc.setLocalDescription(offer);
      })
      .then(() => webrtc2_waitIceGathering(webrtc2_pc, 3000))
      .then(() => {
        let fullOffer = {
          type: webrtc2_pc.localDescription.type,
          sdp: webrtc2_pc.localDescription.sdp
        };
        webrtc2_log_sdp(webrtc2_hostId, " -> Send [Offer] to " + webrtc2_guestId + ":", fullOffer.sdp);
        webrtc2_send_sdp(JSON.stringify(fullOffer), "offer");

        const pollAnswerOnce = () => {
          if (isPollingAnswer || answerProcessed) return;
          isPollingAnswer = true;

          webrtc2_receive_sdp("answer")
            .then(answer => {
              if (answer && answer.sdp && !answerProcessed) {
                if (webrtc2_pc.signalingState !== "have-local-offer") return;

                answerProcessed = true;
                clearInterval(timer_receive_answer);
                timer_receive_answer = null;

                webrtc2_log_sdp(webrtc2_hostId, " -> Receive [Answer] from " + webrtc2_guestId + ":", answer.sdp);
                webrtc2_renderRemoteCandidatesFromSdp(answer.sdp);

                webrtc2_pc.setRemoteDescription(new RTCSessionDescription(answer))
                  .catch(err => webrtc2_log_err("setRemoteDescription: ", err.message));
              }
            })
            .catch(err => console.log(`%cAnswer poll error: ${err.statusText || err}`, `color:red`))
            .finally(() => {
              isPollingAnswer = false;
            });
        };

        timer_receive_answer = setInterval(pollAnswerOnce, 1500);
      })
      .catch(err => webrtc2_log_err("Offer error: ", err.message));
  } else {
    const pollOfferOnce = () => {
      if (isPollingOffer || offerProcessed) return;
      isPollingOffer = true;

      webrtc2_receive_sdp("offer")
        .then(offer => {
          if (offer && offer.sdp && !offerProcessed) {
            if (webrtc2_pc.signalingState !== "stable") return;

            offerProcessed = true;
            clearInterval(timer_receive_offer);
            timer_receive_offer = null;

            webrtc2_log_sdp(webrtc2_hostId, " -> Receive [Offer] from " + webrtc2_guestId + " :", offer.sdp);
            webrtc2_renderRemoteCandidatesFromSdp(offer.sdp);

            webrtc2_pc.setRemoteDescription(new RTCSessionDescription(offer))
              .then(() => webrtc2_pc.createAnswer())
              .then(answer => {
                answer.sdp = webrtc2_chk_ufrag_pwd(webrtc2_hostId, "Answer", answer.sdp);
                answer.sdp = webrtc2_setMediaBitrates(webrtc2_hostId, "Answer", answer.sdp);
                return webrtc2_pc.setLocalDescription(answer);
              })
              .then(() => webrtc2_waitIceGathering(webrtc2_pc, 3000))
              .then(() => {
                let fullAnswer = {
                  type: webrtc2_pc.localDescription.type,
                  sdp: webrtc2_pc.localDescription.sdp
                };
                webrtc2_log_sdp(webrtc2_hostId, " -> Send [Answer] to " + webrtc2_guestId + ":", fullAnswer.sdp);
                webrtc2_send_sdp(JSON.stringify(fullAnswer), "answer");
              })
              .catch(err => webrtc2_log_err("Answer error: ", err.message));
          }
        })
        .catch(err => console.log(`%cOffer poll error: ${err.statusText || err}`, `color:red`))
        .finally(() => {
          isPollingOffer = false;
        });
    };

    pollOfferOnce();
    timer_receive_offer = setInterval(pollOfferOnce, 1500);
  }
}

/**
 * @description Make request XMLHttpRequest.
 * @param {string} params Parameter for request.
 * @return {Promise<string>} Response text.
 */
function webrtc2_makeRequest(params) {
  return new Promise(function(resolve, reject) {
    let xhr = new XMLHttpRequest();
    xhr.open("POST", webrtc2_url_ajax, true);
    xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
    xhr.onload = function() {
      if (this.readyState == 4 && this.status == 200) {
        resolve(this.response);
      } else {
        reject({
          status: this.status,
          statusText: this.statusText
        });
      }
    };
    xhr.onerror = function() {
      reject({
        status: this.status,
        statusText: this.statusText
      });
    };
    xhr.send(params);
  });
}

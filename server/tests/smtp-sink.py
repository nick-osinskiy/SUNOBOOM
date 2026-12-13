"""Local-only SMTP sink for integration tests; never forwards a message."""
import email
import json
import socketserver
import sys
from email import policy


class Sink(socketserver.StreamRequestHandler):
    def respond(self, text):
        self.wfile.write((text + "\r\n").encode())

    def handle(self):
        self.respond("220 localhost demo SMTP")
        while line := self.rfile.readline(100_000):
            command = line.split(maxsplit=1)[0].upper()
            if command in {b"EHLO", b"HELO", b"MAIL", b"RCPT", b"RSET", b"NOOP"}:
                self.respond("250 localhost ok")
            elif command == b"DATA":
                self.respond("354 end with a dot")
                parts = []
                while (chunk := self.rfile.readline(100_000)) not in {b"", b".\r\n"}:
                    parts.append(chunk[1:] if chunk.startswith(b"..") else chunk)
                message = email.message_from_bytes(b"".join(parts), policy=policy.default)
                with open(sys.argv[2], "a", encoding="utf-8") as log:
                    log.write(json.dumps({
                        "to": str(message["To"]),
                        "subject": str(message["Subject"]),
                        "body": message.get_body(preferencelist=("plain",)).get_content(),
                    }, ensure_ascii=False) + "\n")
                self.respond("250 accepted for test")
            elif command == b"QUIT":
                self.respond("221 bye")
                return
            else:
                self.respond("502 unsupported testing command")


with socketserver.TCPServer(("127.0.0.1", int(sys.argv[1])), Sink) as server:
    server.serve_forever()

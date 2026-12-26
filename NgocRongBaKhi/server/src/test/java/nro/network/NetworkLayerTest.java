package nro.network;

import org.junit.jupiter.api.Test;

import java.io.ByteArrayInputStream;
import java.io.ByteArrayOutputStream;
import java.io.DataInputStream;
import java.io.DataOutputStream;
import java.io.IOException;
import java.nio.charset.StandardCharsets;
import java.util.concurrent.atomic.AtomicInteger;
import java.util.concurrent.atomic.AtomicReference;

import static org.junit.jupiter.api.Assertions.assertArrayEquals;
import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.junit.jupiter.api.Assertions.assertFalse;
import static org.junit.jupiter.api.Assertions.assertTrue;

class NetworkLayerTest {

    @Test
    void messageWritesAndReadsPrimitivesAccurately() throws IOException {
        byte[] payload;
        try (Message out = new Message(42)) {
            out.writer().writeByte(7);
            out.writer().writeShort(1234);
            out.writer().writeInt(987_654_321);
            out.writer().writeLong(123_456_789_012L);
            out.writer().writeUTF("Ngọc Rồng Bá Khí");
            payload = out.getData();
        }

        try (Message in = new Message((byte) 42, payload)) {
            assertEquals((byte) 42, in.command());
            assertEquals(7, in.reader().readByte());
            assertEquals(1234, in.reader().readShort());
            assertEquals(987_654_321, in.reader().readInt());
            assertEquals(123_456_789_012L, in.reader().readLong());
            assertEquals("Ngọc Rồng Bá Khí", in.reader().readUTF());
        }
    }

    @Test
    void sessionKeyHandshakeAndTwoWayXorRoundTripMatchesUnityClient() {
        byte[] raw = "NroBaKhiKey!2026".getBytes(StandardCharsets.UTF_8);
        SessionKey serverKey = new SessionKey(raw);

        byte[] wireEncoded = serverKey.encodeForHandshake();
        byte[] clientDecoded = SessionKey.decodeFromHandshake(wireEncoded);
        assertArrayEquals(raw, clientDecoded);

        SessionKey clientKey = new SessionKey(clientDecoded);
        byte[] plain = "Xin chao Ngoc Rong Ba Khi - test wrap around key length 1234567890!".getBytes(StandardCharsets.UTF_8);

        byte[] cipher = new byte[plain.length];
        for (int i = 0; i < plain.length; i++) {
            cipher[i] = serverKey.writeKey(plain[i]);
        }
        byte[] decrypted = new byte[plain.length];
        for (int i = 0; i < cipher.length; i++) {
            decrypted[i] = clientKey.readKey(cipher[i]);
        }
        assertArrayEquals(plain, decrypted);
    }

    @Test
    void encryptedFrameAndLargeCommandEncodingMatchClientProtocol() throws IOException {
        byte[] raw = new byte[]{11, 22, 33, 44, 55, 66, 77, 88};
        SessionKey senderKey = new SessionKey(raw);
        SessionKey receiverKey = new SessionKey(raw);

        // 1. Standard encrypted frame
        ByteArrayOutputStream baos = new ByteArrayOutputStream();
        try (Message out = new Message(-29)) {
            out.writer().writeUTF("hello");
            GameSession.writeFrame(new DataOutputStream(baos), out, senderKey, true);
        }
        try (Message in = GameSession.readFrame(
                new DataInputStream(new ByteArrayInputStream(baos.toByteArray())), receiverKey, true)) {
            assertEquals((byte) -29, in.command());
            assertEquals("hello", in.reader().readUTF());
        }

        // 2. Large command (cmd = 12, matching PRJ_2Tab_550K Session_ME.cs)
        assertTrue(SessionKey.isLargeCommand((byte) 12));
        assertTrue(SessionKey.isLargeCommand((byte) -32));
        assertFalse(SessionKey.isLargeCommand((byte) -29));

        ByteArrayOutputStream largeOut = new ByteArrayOutputStream();
        byte[] body = new byte[300];
        for (int i = 0; i < body.length; i++) {
            body[i] = (byte) (i & 0xFF);
        }
        try (Message out = new Message(12)) {
            out.writer().write(body);
            GameSession.writeFrame(new DataOutputStream(largeOut), out, senderKey, true);
        }

        // Decode exactly as Unity Session_ME.cs::readMessage2()
        DataInputStream dis = new DataInputStream(new ByteArrayInputStream(largeOut.toByteArray()));
        byte cmd = receiverKey.readKey(dis.readByte());
        assertEquals((byte) 12, cmd);
        int b1 = receiverKey.readKey(dis.readByte()) + 128;
        int b2 = receiverKey.readKey(dis.readByte()) + 128;
        int b3 = receiverKey.readKey(dis.readByte()) + 128;
        int decodedLen = (b3 * 256 + b2) * 256 + b1;
        assertEquals(300, decodedLen);

        byte[] decodedBody = new byte[decodedLen];
        dis.readFully(decodedBody);
        for (int i = 0; i < decodedBody.length; i++) {
            decodedBody[i] = receiverKey.readKey(decodedBody[i]);
        }
        assertArrayEquals(body, decodedBody);
    }

    @Test
    void sessionManagerEnforcesMaxPerIpAndMaxPlayers() {
        SessionManager manager = new SessionManager(2, 3);
        PacketDispatcher dispatcher = new PacketDispatcher();

        GameSession s1 = new GameSession(1, "10.0.0.1", SessionKey.generateRandom(), dispatcher);
        GameSession s2 = new GameSession(2, "10.0.0.1", SessionKey.generateRandom(), dispatcher);
        GameSession s3 = new GameSession(3, "10.0.0.1", SessionKey.generateRandom(), dispatcher);
        GameSession s4 = new GameSession(4, "10.0.0.2", SessionKey.generateRandom(), dispatcher);
        GameSession s5 = new GameSession(5, "10.0.0.3", SessionKey.generateRandom(), dispatcher);

        assertTrue(manager.tryRegister(s1));
        assertTrue(manager.tryRegister(s2));
        assertFalse(manager.tryRegister(s3)); // exceeds maxPerIp=2
        assertTrue(manager.tryRegister(s4));
        assertFalse(manager.tryRegister(s5)); // exceeds maxPlayers=3

        assertEquals(3, manager.activeCount());
        assertEquals(2, manager.countForIp("10.0.0.1"));

        manager.unregister(s1);
        assertEquals(2, manager.activeCount());
        assertEquals(1, manager.countForIp("10.0.0.1"));
        assertTrue(manager.tryRegister(s3));
    }

    @Test
    void packetDispatcherRoutesRegisteredCommandsSafely() {
        PacketDispatcher dispatcher = new PacketDispatcher();
        AtomicInteger hits = new AtomicInteger(0);
        AtomicReference<String> receivedText = new AtomicReference<>();

        dispatcher.register(-29, (session, msg) -> {
            hits.incrementAndGet();
            receivedText.set(msg.reader().readUTF());
        });

        GameSession session = new GameSession(10, "127.0.0.1", SessionKey.generateRandom(), dispatcher);

        byte[] payload;
        try (Message out = new Message(-29)) {
            out.writer().writeUTF("ping");
            payload = out.getData();
        } catch (IOException e) {
            throw new AssertionError(e);
        }

        try (Message in = new Message((byte) -29, payload)) {
            dispatcher.dispatch(session, in);
        }
        assertEquals(1, hits.get());
        assertEquals("ping", receivedText.get());

        // Unregistered cmd must not throw
        try (Message unknown = new Message((byte) 99, new byte[0])) {
            dispatcher.dispatch(session, unknown);
        }
        assertEquals(1, hits.get());
    }
}

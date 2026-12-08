package nro.protocol.presenter;

import java.util.List;
import nro.models.player.Player;
import nro.models.radar.Card;
import nro.models.radar.OptionCard;
import nro.models.radar.RadarCard;
import nro.network.Message;
import nro.services.Service;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Presenter chịu trách nhiệm đóng gói các gói tin Sổ sưu tầm / Radar (cmd 127).
 */
public final class RadarPresenter {

    private static final Logger log = LoggerFactory.getLogger(RadarPresenter.class);

    private RadarPresenter() {
    }

    private static final class Holder {
        private static final RadarPresenter INSTANCE = new RadarPresenter();
    }

    public static RadarPresenter gI() {
        return Holder.INSTANCE;
    }

    public void sendRadar(Player pl, List<Card> cards, List<RadarCard> templates) {
        if (pl == null || templates == null) return;
        Message m = null;
        try {
            m = new Message(127);
            m.writer().writeByte(0);
            m.writer().writeShort(templates.size());
            for (RadarCard radar : templates) {
                Card card = cards.stream().filter(c -> c.Id == radar.Id).findFirst().orElse(null);
                if (card == null) {
                    card = new Card(radar.Max, radar.Options);
                }
                m.writer().writeShort(radar.Id);
                m.writer().writeShort(radar.IconId);
                m.writer().writeByte(radar.Rank);
                m.writer().writeByte(card.Amount);
                m.writer().writeByte(card.MaxAmount);
                m.writer().writeByte(radar.Type);
                switch (radar.Type) {
                    case 0:
                        m.writer().writeShort(radar.Template);
                        break;
                    case 1:
                        m.writer().writeShort(radar.Head);
                        m.writer().writeShort(radar.Body);
                        m.writer().writeShort(radar.Leg);
                        m.writer().writeShort(radar.Bag);
                        break;
                }
                m.writer().writeUTF(radar.Name);
                m.writer().writeUTF(radar.Info);
                m.writer().writeByte(card.Level);
                m.writer().writeByte(card.Used);
                m.writer().writeByte(radar.Options.size());
                for (OptionCard option : radar.Options) {
                    m.writer().writeByte(option.id);
                    m.writer().writeShort(option.param);
                    m.writer().writeByte(option.active);
                }
            }
            m.writer().flush();
            pl.sendMessage(m);
        } catch (Exception e) {
            log.warn("Loi gui sendRadar (127) cho player {}", pl.id, e);
        } finally {
            if (m != null) {
                m.cleanup();
            }
        }
    }

    public void sendRadarUse(Player pl, short id, int use) {
        if (pl == null) return;
        Message message = null;
        try {
            message = new Message(127);
            message.writer().writeByte(1);
            message.writer().writeShort(id);
            message.writer().writeByte(use);
            message.writer().flush();
            pl.sendMessage(message);
        } catch (Exception e) {
            log.warn("Loi gui sendRadarUse (127) cho player {}", pl.id, e);
        } finally {
            if (message != null) {
                message.cleanup();
            }
        }
    }

    public void sendRadarSetLevel(Player pl, int id, int level) {
        if (pl == null) return;
        Message message = null;
        try {
            message = new Message(127);
            message.writer().writeByte(2);
            message.writer().writeShort(id);
            message.writer().writeByte(level);
            message.writer().flush();
            pl.sendMessage(message);
        } catch (Exception e) {
            log.warn("Loi gui sendRadarSetLevel (127) cho player {}", pl.id, e);
        } finally {
            if (message != null) {
                message.cleanup();
            }
        }
    }

    public void sendRadarSetAmount(Player pl, int id, int amount, int maxAmount) {
        if (pl == null) return;
        Message message = null;
        try {
            message = new Message(127);
            message.writer().writeByte(3);
            message.writer().writeShort(id);
            message.writer().writeByte(amount);
            message.writer().writeByte(maxAmount);
            message.writer().flush();
            pl.sendMessage(message);
        } catch (Exception e) {
            log.warn("Loi gui sendRadarSetAmount (127) cho player {}", pl.id, e);
        } finally {
            if (message != null) {
                message.cleanup();
            }
        }
    }

    public void sendAura(Player pl, int idAura, int idEffSetItem) {
        if (pl == null) return;
        Message message = null;
        try {
            message = new Message(127);
            message.writer().writeByte(4);
            message.writer().writeInt((int) pl.id);
            message.writer().writeShort(idAura);
            message.writer().writeByte(idEffSetItem);
            Service.gI().sendMessAllPlayer(message);
        } catch (Exception e) {
            log.warn("Loi gui sendAura (127) cho player {}", pl.id, e);
        } finally {
            if (message != null) {
                message.cleanup();
            }
        }
    }
}

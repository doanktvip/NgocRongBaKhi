package nro.protocol.presenter;

import nro.models.player.Player;
import nro.services.ChatService;

/**
 * Presenter responsible for routing chat packets and speech bubble rendering.
 *
 * @author By Antigravity
 */
public final class ChatPresenter {

    private static final ChatPresenter INSTANCE = new ChatPresenter();

    private ChatPresenter() {
    }

    public static ChatPresenter gI() {
        return INSTANCE;
    }

    /**
     * Checks if text contains banned spam/abuse keywords.
     */
    public boolean isMessageContainsThang(String text) {
        return ChatService.gI().isMessageContainsThang(text);
    }

    /**
     * Dispatches a public speech bubble in the current zone.
     */
    public void chat(Player player, String text) {
        ChatService.gI().chat(player, text);
    }

    /**
     * Dispatches a private bubble visible only to the recipient.
     */
    public void chatJustForMe(Player me, Player plChat, String text) {
        ChatService.gI().chatJustForMe(me, plChat, text);
    }
}

package nro.data;

import nro.network.MySession;
import nro.protocol.presenter.ItemDataPresenter;

public class ItemData {

    public static void updateItem(MySession session) {
        ItemDataPresenter.gI().updateItem(session);
    }
}

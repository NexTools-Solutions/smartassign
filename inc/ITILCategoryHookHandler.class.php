<?php

class PluginSmartassignCategoryHandler implements PluginSmartassignItemHandlerInterface
{
    public function itemAdded(CommonDBTM $item)
    {
        if ($item->getType() !== 'ITILCategory') {
            return;
        }
        (new PluginSmartassignAssignmentStore())->insertItilCategory((int) $item->fields['id']);
    }

    public function itemDeleted(CommonDBTM $item)
    {
        if ($item->getType() !== 'ITILCategory') {
            return;
        }
        (new PluginSmartassignAssignmentStore())->updateIsActive((int) $item->fields['id'], 0);
    }

    public function itemPurged(CommonDBTM $item)
    {
        if ($item->getType() !== 'ITILCategory') {
            return;
        }
        (new PluginSmartassignAssignmentStore())->deleteItilCategory((int) $item->fields['id']);
    }
}

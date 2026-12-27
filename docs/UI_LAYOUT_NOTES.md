# Public layout notes

The existing HelpHive colors, type, logo and artwork provide the visual system. The public layout uses the search and results hierarchy observed on [Idealist](https://www.idealist.org/en).

| Page | Layout change | Mobile behavior |
|---|---|---|
| Home | Keyword and text location search appears in the hero above a browse link. | Search fields stack in the current hero card. |
| Opportunities | Search and date fields lead the page. Existing filter chips sit in a separate disclosure above the results count. Server-rendered cards share a title, organization, cause, location, date, capacity and bookmark layout. | Search fields stack. The filter disclosure opens a scrollable panel. Cards use one column and 44px controls. |
| Detail | The title, organization, place, deadline and capacity lead to a clear registration action. | The existing card narrows to one column and the action stays reachable at the bottom. |
| Saved | The listing reuses the result card, shows the count and exposes each availability state and registration action. | Cards use one column. Closed and unavailable entries show a disabled action. |

Keyword, location and dates submit a full database search. Legacy chips filter the current results page. Empty search results use an empty state. The public listing remains six results per server page. No external reference assets or styles were added.
